<?php
/**
 * Template Name: Refund Policy (Themes Plugin)
 *
 * Rich, dynamic Refund Policy page. Contact/brand values pulled from
 * prolex_child_get() so admins can update from Themes Plugin Settings.
 *
 * @package Prolex
 */
if ( ! defined( 'ABSPATH' ) ) exit;

get_header();

$brand = get_bloginfo( 'name' );
$email = function_exists( 'prolex_child_get' ) ? (string) prolex_child_get( 'header_email', 'admin@themesplugin.net' ) : 'admin@themesplugin.net';
$phone = function_exists( 'prolex_child_get' ) ? (string) prolex_child_get( 'header_phone', '+880 19190 52411' ) : '+880 19190 52411';
$wa    = preg_replace( '/[^0-9]/', '', function_exists( 'prolex_child_get' ) ? (string) prolex_child_get( 'header_whatsapp', '8801919052411' ) : '8801919052411' );
$wa_url= 'https://wa.me/' . $wa;
$updated = date_i18n( 'F j, Y' );
?>

<main id="primary" class="site-main epbd-refund">

	<section class="epbd-refund__hero">
		<div class="container">
			<p class="eyebrow"><?php esc_html_e( 'গ্রাহক নিশ্চয়তা', 'prolex' ); ?></p>
			<h1><?php esc_html_e( 'রিফান্ড পলিসি', 'prolex' ); ?></h1>
			<p class="lead"><?php
			/* translators: %s: brand */
			printf( esc_html__( '%s-এ আপনার আস্থা আমাদের কাছে সর্বোচ্চ গুরুত্বপূর্ণ। স্বচ্ছ ও ন্যায্য রিফান্ড নীতিমালা — যাতে আপনি নিশ্চিন্তে কেনাকাটা করতে পারেন।', 'prolex' ), esc_html( $brand ) ); ?></p>
			<p class="meta"><?php echo esc_html( sprintf( __( 'সর্বশেষ আপডেট: %s', 'prolex' ), $updated ) ); ?></p>
		</div>
	</section>

	<section class="epbd-refund__highlights">
		<div class="container epbd-refund__hlgrid">
			<div class="epbd-hl"><span class="ic">🛡️</span><strong><?php esc_html_e( '৩০ দিনের গ্যারান্টি', 'prolex' ); ?></strong><span><?php esc_html_e( 'লাইসেন্স অ্যাক্টিভেট না হলে পূর্ণ রিফান্ড', 'prolex' ); ?></span></div>
			<div class="epbd-hl"><span class="ic">⚡</span><strong><?php esc_html_e( '৭২ ঘণ্টায় প্রসেস', 'prolex' ); ?></strong><span><?php esc_html_e( 'অনুমোদনের পর দ্রুত পেমেন্ট ফেরত', 'prolex' ); ?></span></div>
			<div class="epbd-hl"><span class="ic">🇧🇩</span><strong><?php esc_html_e( 'বাংলায় সাপোর্ট', 'prolex' ); ?></strong><span><?php esc_html_e( 'WhatsApp/ফোনে সরাসরি সহায়তা', 'prolex' ); ?></span></div>
			<div class="epbd-hl"><span class="ic">🤝</span><strong><?php esc_html_e( 'কোনো শর্ত নেই', 'prolex' ); ?></strong><span><?php esc_html_e( 'যোগ্য হলে কোনো জটিল প্রশ্ন ছাড়াই রিফান্ড', 'prolex' ); ?></span></div>
		</div>
	</section>

	<section class="epbd-refund__body">
		<div class="container epbd-refund__wrap">

			<h2 id="overview">১. সংক্ষিপ্ত বিবরণ</h2>
			<p><?php
			/* translators: %s: brand */
			printf( esc_html__( '%s ডিজিটাল লাইসেন্সড সফটওয়্যার (WordPress থিম, প্লাগইন ও টুলস) বিক্রি করে। ডিজিটাল পণ্যের বিশেষ প্রকৃতির কারণে রিফান্ড নির্দিষ্ট কিছু শর্তের ভিত্তিতে প্রযোজ্য — যা নিচে বিস্তারিতভাবে বর্ণনা করা হলো।', 'prolex' ), esc_html( $brand ) ); ?></p>

			<h2 id="eligible">২. কোন ক্ষেত্রে রিফান্ড পাবেন</h2>
			<ul class="epbd-list epbd-list--check">
				<li><?php esc_html_e( 'লাইসেন্স কী ডেভেলপারের সার্ভারে এখনো অ্যাক্টিভেট করা হয়নি।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'প্রোডাক্ট ডাউনলোড সম্ভব হচ্ছে না এবং আমাদের টেকনিক্যাল টিম সমাধান দিতে ব্যর্থ।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'একই পণ্য ভুলবশত দুইবার কিনে ফেলেছেন (ডুপ্লিকেট অর্ডার)।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'ভুল প্রোডাক্ট অর্ডার করেছেন এবং ৭ দিনের মধ্যে আমাদের জানিয়েছেন (এক্সচেঞ্জ অথবা রিফান্ড)।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'প্রোডাক্ট ডেসক্রিপশনের সাথে বাস্তব ফিচারে গুরুতর অসংগতি রয়েছে।', 'prolex' ); ?></li>
			</ul>

			<h2 id="non-eligible">৩. কোন ক্ষেত্রে রিফান্ড প্রযোজ্য নয়</h2>
			<ul class="epbd-list epbd-list--x">
				<li><?php esc_html_e( 'লাইসেন্স ইতোমধ্যে অ্যাক্টিভেট হয়ে গেছে (ডিজিটাল লাইসেন্সের আন্তর্জাতিক শিল্পমান)।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'কেনার ৩০ দিন পার হয়ে গেছে।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'হোস্টিং, সার্ভার কনফিগারেশন, থার্ড-পার্টি প্লাগইন সংঘর্ষ বা ব্যবহারকারীর ভুলে সৃষ্ট সমস্যা।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'প্রোডাক্টের ফিচার সম্পর্কে পূর্বাহ্নে যা ডকুমেন্টেশনে স্পষ্ট ছিল, সেটি জানার পরও রিফান্ড দাবি।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'কেনার পর "মত পরিবর্তন" বা "আর প্রয়োজন নেই" — এই ধরনের কারণ।', 'prolex' ); ?></li>
				<li><?php esc_html_e( 'কাস্টমাইজেশন সার্ভিস, ইনস্টলেশন সার্ভিস বা ম্যানুয়াল সাপোর্ট প্যাকেজ কাজ শুরু হওয়ার পর।', 'prolex' ); ?></li>
			</ul>

			<h2 id="process">৪. রিফান্ড আবেদন প্রক্রিয়া</h2>
			<ol class="epbd-list epbd-list--step">
				<li><strong><?php esc_html_e( 'যোগাযোগ:', 'prolex' ); ?></strong> <?php
				/* translators: 1: email, 2: WhatsApp link */
				printf( wp_kses_post( __( 'প্রথমে আমাদের সাপোর্ট টিমকে জানান — <a href="mailto:%1$s" data-epbd-cta="email" data-epbd-location="process-step">%1$s</a> অথবা <a href="%2$s" target="_blank" rel="noopener" data-epbd-cta="whatsapp" data-epbd-location="process-step">WhatsApp</a>-এ মেসেজ দিন।', 'prolex' ) ), esc_attr( $email ), esc_url( $wa_url ) ); ?></li>
				<li><strong><?php esc_html_e( 'তথ্য দিন:', 'prolex' ); ?></strong> <?php esc_html_e( 'অর্ডার নম্বর, কেনার তারিখ, প্রোডাক্টের নাম ও রিফান্ডের সংক্ষিপ্ত কারণ।', 'prolex' ); ?></li>
				<li><strong><?php esc_html_e( 'যাচাই:', 'prolex' ); ?></strong> <?php esc_html_e( 'আমাদের টিম ২৪–৪৮ ঘণ্টার মধ্যে আপনার আবেদন যাচাই করবে এবং প্রয়োজনে সমস্যা সমাধানের চেষ্টা করবে।', 'prolex' ); ?></li>
				<li><strong><?php esc_html_e( 'অনুমোদন:', 'prolex' ); ?></strong> <?php esc_html_e( 'রিফান্ড অনুমোদিত হলে ৭২ ঘণ্টার মধ্যে আপনার মূল পেমেন্ট মাধ্যমে (bKash / Nagad / Rocket / ব্যাংক / কার্ড) টাকা ফেরত পাঠানো হবে।', 'prolex' ); ?></li>
				<li><strong><?php esc_html_e( 'নিষ্পত্তি:', 'prolex' ); ?></strong> <?php esc_html_e( 'রিফান্ডের পর সংশ্লিষ্ট লাইসেন্স কী ডিঅ্যাক্টিভেট ও বাতিল করা হবে।', 'prolex' ); ?></li>
			</ol>

			<h2 id="time">৫. কতক্ষণ লাগবে?</h2>
			<div class="epbd-table">
				<div class="row head"><span><?php esc_html_e( 'পেমেন্ট মাধ্যম', 'prolex' ); ?></span><span><?php esc_html_e( 'প্রসেসিং সময়', 'prolex' ); ?></span></div>
				<div class="row"><span>bKash / Nagad / Rocket</span><span><?php esc_html_e( '২৪–৭২ ঘণ্টা', 'prolex' ); ?></span></div>
				<div class="row"><span><?php esc_html_e( 'ব্যাংক ট্রান্সফার', 'prolex' ); ?></span><span><?php esc_html_e( '৩–৫ কার্যদিবস', 'prolex' ); ?></span></div>
				<div class="row"><span><?php esc_html_e( 'ক্রেডিট/ডেবিট কার্ড', 'prolex' ); ?></span><span><?php esc_html_e( '৫–১০ কার্যদিবস (ব্যাংকের নিজস্ব নীতিমালা অনুযায়ী)', 'prolex' ); ?></span></div>
			</div>

			<h2 id="cancel">৬. অর্ডার ক্যান্সেল</h2>
			<p><?php esc_html_e( 'লাইসেন্স ইস্যু হওয়ার আগে যেকোনো সময় ১০০% ফ্রি ক্যান্সেলেশনের সুযোগ আছে। ইস্যুর পর ক্যান্সেলেশন রিফান্ড পলিসির অধীনে বিবেচিত হবে।', 'prolex' ); ?></p>

			<h2 id="store-credit">৭. Multi-site License ও Store Credit (নতুন)</h2>
			<p><?php esc_html_e( 'একাধিক-সাইট লাইসেন্স (যেমন ৫-সাইট, ১০-সাইট, ২০-সাইট প্যাক) কেনার পর যদি কিছু সাইট ইতোমধ্যে activate হয়ে থাকে — পূর্ণ অর্থ-রিফান্ড সম্ভব নয়, তবে আমরা গ্রাহক-বান্ধব Store Credit সুবিধা দিচ্ছি:', 'prolex' ); ?></p>
			<ul class="epbd-list epbd-list--check">
				<li><strong><?php esc_html_e( '১০০% Store Credit:', 'prolex' ); ?></strong> <?php esc_html_e( 'অব্যবহৃত সাইটের সমান মূল্য আপনার অ্যাকাউন্টে Store Credit হিসেবে যোগ হবে — মেয়াদ ১২ মাস।', 'prolex' ); ?></li>
				<li><strong><?php esc_html_e( 'যেকোনো প্রোডাক্টে ব্যবহার:', 'prolex' ); ?></strong> <?php esc_html_e( 'এই credit দিয়ে আপনি যেকোনো অন্য থিম/প্লাগইন/সার্ভিস কিনতে পারবেন — চেকআউটে স্বয়ংক্রিয়ভাবে apply অপশন আসবে।', 'prolex' ); ?></li>
				<li><strong><?php esc_html_e( 'কোনো ফি নেই:', 'prolex' ); ?></strong> <?php esc_html_e( 'Store credit-এ রূপান্তরের জন্য কোনো ফি বা পেনাল্টি কাটা হয় না।', 'prolex' ); ?></li>
				<li><strong><?php esc_html_e( 'উদাহরণ:', 'prolex' ); ?></strong> <?php esc_html_e( '২০-সাইট প্যাক (২০০০৳) — ২টা সাইটে activate করেছেন — বাকি ১৮টা সাইটের সমান = ১৮০০৳ Store Credit পাবেন।', 'prolex' ); ?></li>
			</ul>
			<p><?php esc_html_e( 'Store Credit-এর জন্য আবেদন করতে', 'prolex' ); ?> <a href="<?php echo esc_url( $wa_url ); ?>" data-epbd-cta="whatsapp" data-epbd-location="store-credit-section" target="_blank" rel="noopener">WhatsApp</a> <?php esc_html_e( 'অথবা', 'prolex' ); ?> <a href="mailto:<?php echo esc_attr( $email ); ?>" data-epbd-cta="email" data-epbd-location="store-credit-section"><?php echo esc_html( $email ); ?></a><?php esc_html_e( '-এ অর্ডার নম্বরসহ মেসেজ দিন। ২৪–৪৮ ঘণ্টার মধ্যে credit আপনার অ্যাকাউন্টে যোগ হবে — “My Account → Store Credit” থেকে দেখা যাবে।', 'prolex' ); ?></p>
			<p><?php esc_html_e( 'বর্তমান ব্যালেন্স ও লেনদেন ইতিহাস দেখতে:', 'prolex' ); ?> <a href="<?php echo esc_url( home_url( '/account/' ) ); ?>"><?php esc_html_e( 'My Account → Store Credit', 'prolex' ); ?></a></p>

			<h2 id="chargeback">৮. চার্জব্যাক ও বিতর্ক</h2>
			<p><?php esc_html_e( 'রিফান্ডের আবেদন না করে সরাসরি ব্যাংক/পেমেন্ট প্রোভাইডারের কাছে চার্জব্যাক বা বিতর্ক উত্থাপন করলে — সেই অ্যাকাউন্ট স্থায়ীভাবে ব্লক করা হতে পারে এবং সংশ্লিষ্ট লাইসেন্স তাৎক্ষণিক বাতিল হবে। আমরা অনুরোধ করব, প্রথমে আমাদের সাথে কথা বলুন — অধিকাংশ সমস্যা সরাসরি সমাধান সম্ভব।', 'prolex' ); ?></p>

			<h2 id="contact">৯. আমাদের সাথে যোগাযোগ</h2>
			<p><?php esc_html_e( 'রিফান্ড বা যেকোনো অর্ডার-সম্পর্কিত প্রশ্নে নিচের মাধ্যমে যোগাযোগ করুন:', 'prolex' ); ?></p>
			<div class="epbd-refund__contact">
				<a href="mailto:<?php echo esc_attr( $email ); ?>" data-epbd-cta="email" data-epbd-location="contact-block"><span class="ic">📧</span><?php echo esc_html( $email ); ?></a>
				<a href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener" data-epbd-cta="whatsapp" data-epbd-location="contact-block"><span class="ic">💬</span>WhatsApp: <?php echo esc_html( $phone ); ?></a>
				<a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ); ?>" data-epbd-cta="phone" data-epbd-location="contact-block"><span class="ic">📞</span><?php echo esc_html( $phone ); ?></a>
			</div>

			<div class="epbd-refund__note"><strong><?php esc_html_e( 'বিশেষ দ্রষ্টব্য:', 'prolex' ); ?></strong> <?php esc_html_e( 'এই পলিসি যেকোনো সময় পরিবর্তন বা পরিমার্জন করার অধিকার সংরক্ষণ করি। সংশোধিত পলিসি এই পেইজে প্রকাশের সাথে সাথেই কার্যকর হবে।', 'prolex' ); ?></p>
		</div>
	</section>

</main>

<style>
.epbd-refund{background:var(--prolex-bg,#fff);color:var(--prolex-text,#0f172a)}
.epbd-refund .container{max-width:1100px;margin:0 auto;padding:0 20px}
.epbd-refund__hero{padding:56px 0 32px;text-align:center;background:linear-gradient(135deg,color-mix(in oklab,var(--prolex-primary,#2563eb) 6%, #fff),color-mix(in oklab,var(--prolex-secondary,#1e3a8a) 4%, #fff))}
.epbd-refund__hero .eyebrow{text-transform:uppercase;letter-spacing:.12em;font-size:.85rem;color:var(--prolex-primary,#2563eb);font-weight:600;margin:0 0 8px}
.epbd-refund__hero h1{font-size:clamp(1.7rem,3vw,2.4rem);margin:0 0 12px;font-weight:700;color:#0f172a}
.epbd-refund__hero .lead{max-width:760px;margin:0 auto;color:#334155;line-height:1.75}
.epbd-refund__hero .meta{margin-top:14px;font-size:.85rem;color:#64748b}
.epbd-refund__highlights{padding:32px 0;background:#f8fafc;border-top:1px solid #e2e8f0;border-bottom:1px solid #e2e8f0}
.epbd-refund__hlgrid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px}
.epbd-hl{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:18px;text-align:center;display:flex;flex-direction:column;gap:6px}
.epbd-hl .ic{font-size:1.7rem}
.epbd-hl strong{font-size:1rem;color:var(--prolex-secondary,#1e3a8a)}
.epbd-hl span:last-child{color:#475569;font-size:.88rem;line-height:1.5}
.epbd-refund__body{padding:48px 0}
.epbd-refund__wrap h2{font-size:1.3rem;margin:30px 0 12px;color:var(--prolex-secondary,#1e3a8a);scroll-margin-top:80px}
.epbd-refund__wrap h2:first-child{margin-top:0}
.epbd-refund__wrap p{line-height:1.85;color:#334155;margin:0 0 12px}
.epbd-list{margin:0 0 16px;padding-left:1.2rem;line-height:1.9;color:#334155}
.epbd-list li{margin-bottom:8px}
.epbd-list--check{list-style:none;padding-left:0}
.epbd-list--check li{padding-left:28px;position:relative}
.epbd-list--check li::before{content:'✓';position:absolute;left:0;top:0;color:#16a34a;font-weight:800}
.epbd-list--x{list-style:none;padding-left:0}
.epbd-list--x li{padding-left:28px;position:relative}
.epbd-list--x li::before{content:'✕';position:absolute;left:0;top:0;color:#dc2626;font-weight:800}
.epbd-list--step{list-style:decimal;padding-left:1.4rem}
.epbd-table{border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;margin:8px 0 16px;background:#fff}
.epbd-table .row{display:grid;grid-template-columns:1fr 1fr;gap:0}
.epbd-table .row+.row{border-top:1px solid #e2e8f0}
.epbd-table .row span{padding:12px 16px;color:#334155}
.epbd-table .row.head{background:#f1f5f9}
.epbd-table .row.head span{font-weight:700;color:#0f172a}
.epbd-refund__contact{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin:6px 0 18px}
.epbd-refund__contact a{display:flex;gap:10px;align-items:center;padding:14px;border:1px solid #e2e8f0;border-radius:12px;text-decoration:none;color:#0f172a;background:#fff;transition:transform .15s ease, box-shadow .15s ease, border-color .15s ease}
.epbd-refund__contact a:hover{transform:translateY(-2px);box-shadow:0 8px 18px rgba(15,23,42,.06);border-color:color-mix(in oklab,var(--prolex-primary,#2563eb) 35%, #e2e8f0)}
.epbd-refund__contact .ic{font-size:1.2rem}
.epbd-refund__note{margin-top:24px;padding:16px 18px;background:color-mix(in oklab,var(--prolex-primary,#2563eb) 6%, #fff);border-left:4px solid var(--prolex-primary,#2563eb);border-radius:8px;color:#334155;line-height:1.8}
@media (max-width:780px){
	.epbd-refund__hlgrid{grid-template-columns:repeat(2,1fr)}
	.epbd-refund__contact{grid-template-columns:1fr}
}
</style>

<?php
/* ---------- Click tracker: dataLayer + gtag + fbq + server beacon ---------- */
$ajax_url = esc_url_raw( admin_url( 'admin-ajax.php' ) );
?>
<script>
(function(){
	var AJAX = <?php echo wp_json_encode( $ajax_url ); ?>;
	var PAGE = 'refund-policy';
	function track(cta, location){
		try {
			var payload = { event:'epbd_cta_click', cta_type:cta, cta_location:location, page:PAGE, ts:Date.now() };
			// GTM / GA4 dataLayer
			window.dataLayer = window.dataLayer || [];
			window.dataLayer.push(payload);
			// gtag (GA4 direct)
			if (typeof window.gtag === 'function') {
				window.gtag('event', 'epbd_cta_click', {
					cta_type: cta,
					cta_location: location,
					page_path: '/' + PAGE + '/'
				});
			}
			// Meta Pixel
			if (typeof window.fbq === 'function') {
				window.fbq('trackCustom', 'EPBD_CTA_Click', { cta_type:cta, location:location, page:PAGE });
			}
			// Server-side counter (sendBeacon — non-blocking, survives navigation)
			if (navigator.sendBeacon) {
				navigator.sendBeacon(AJAX, fd);
			} else {
				fetch(AJAX, { method:'POST', body:fd, keepalive:true, credentials:'same-origin' }).catch(function(){});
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

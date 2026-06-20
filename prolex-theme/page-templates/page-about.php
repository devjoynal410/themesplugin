<?php
/**
 * Template Name: About Us (Themes Plugin)
 *
 * Rich, dynamic About page for themesplugin.net / Themes Plugin.
 * All contact/brand values come from prolex_child_get() so the site owner
 * can change them from Appearance → Themes Plugin Settings without editing code.
 *
 * @package Prolex
 */
if ( ! defined( 'ABSPATH' ) ) exit;

get_header();

$brand_name = get_bloginfo( 'name' );
$tagline    = function_exists( 'prolex_child_get' ) ? (string) prolex_child_get( 'site_tagline', get_bloginfo( 'description' ) ) : get_bloginfo( 'description' );
$email      = function_exists( 'prolex_child_get' ) ? (string) prolex_child_get( 'header_email', 'admin@themesplugin.net' ) : 'admin@themesplugin.net';
$phone      = function_exists( 'prolex_child_get' ) ? (string) prolex_child_get( 'header_phone', '+880 19190 52411' ) : '+880 19190 52411';
$wa_raw     = function_exists( 'prolex_child_get' ) ? (string) prolex_child_get( 'header_whatsapp', '8801919052411' ) : '8801919052411';
$wa_url     = 'https://wa.me/' . preg_replace( '/[^0-9]/', '', $wa_raw );
$years      = max( 1, (int) date( 'Y' ) - 2018 );
?>

<main id="primary" class="site-main epbd-about">

	<section class="epbd-about__hero">
		<div class="container">
			<p class="eyebrow"><?php esc_html_e( 'আমাদের সম্পর্কে', 'prolex' ); ?></p>
			<h1 class="epbd-about__title">
				<?php
				/* translators: %s: brand name */
				printf( esc_html__( '%s — বাংলাদেশের বিশ্বস্ত প্রিমিয়াম WordPress মার্কেটপ্লেস', 'prolex' ), esc_html( $brand_name ) );
				?>
			</h1>
			<p class="epbd-about__lead">
				<?php esc_html_e( 'অরিজিনাল লাইসেন্সড থিম, প্লাগইন ও অপ্টিমাইজেশন টুলস — সাশ্রয়ী মূল্যে, দ্রুত ডেলিভারিতে, বাংলা ভাষায় ১০০% সাপোর্টসহ। আপনার ওয়েবসাইট দ্রুত, নিরাপদ ও প্রফেশনাল রাখার জন্য একটি পূর্ণাঙ্গ সমাধান।', 'prolex' ); ?>
			</p>
			<div class="epbd-about__cta">
				<a class="ph-btn ph-btn--primary" href="<?php echo esc_url( home_url( '/themes/' ) ); ?>"><?php esc_html_e( 'থিম দেখুন', 'prolex' ); ?></a>
				<a class="ph-btn ph-btn--whatsapp" href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'WhatsApp-এ কথা বলুন', 'prolex' ); ?></a>
			</div>
		</div>
	</section>

	<section class="epbd-about__stats">
		<div class="container epbd-about__stats-grid">
			<div class="epbd-stat"><span class="epbd-stat__num"><?php echo esc_html( $years ); ?>+</span><span class="epbd-stat__label"><?php esc_html_e( 'বছরের অভিজ্ঞতা', 'prolex' ); ?></span></div>
			<div class="epbd-stat"><span class="epbd-stat__num">10K+</span><span class="epbd-stat__label"><?php esc_html_e( 'সন্তুষ্ট গ্রাহক', 'prolex' ); ?></span></div>
			<div class="epbd-stat"><span class="epbd-stat__num">150+</span><span class="epbd-stat__label"><?php esc_html_e( 'প্রিমিয়াম প্রোডাক্ট', 'prolex' ); ?></span></div>
			<div class="epbd-stat"><span class="epbd-stat__num">24/7</span><span class="epbd-stat__label"><?php esc_html_e( 'বাংলা সাপোর্ট', 'prolex' ); ?></span></div>
		</div>
	</section>

	<section class="epbd-about__story">
		<div class="container epbd-about__two-col">
			<div>
				<h2><?php esc_html_e( 'আমাদের গল্প', 'prolex' ); ?></h2>
				<p><?php
				/* translators: %1$s: brand name, %2$d: founding year */
				printf( esc_html__( '%1$s যাত্রা শুরু করে %2$d সালে — একটি সাধারণ লক্ষ্য নিয়ে: বাংলাদেশের ফ্রিল্যান্সার, এজেন্সি ও ছোট-বড় ব্যবসার হাতে অরিজিনাল প্রিমিয়াম WordPress টুলস সাশ্রয়ী মূল্যে পৌঁছে দেওয়া। আজ আমরা গর্বিত যে হাজারো গ্রাহক প্রতিদিন আমাদের প্ল্যাটফর্ম থেকে তাদের পছন্দের থিম, প্লাগইন ও অপ্টিমাইজেশন সফটওয়্যার সংগ্রহ করছেন।', 'prolex' ), esc_html( $brand_name ), 2018 ); ?></p>
				<p><?php esc_html_e( 'আমরা প্রতিটি প্রোডাক্টের জন্য ডেভেলপারের সাথে সরাসরি লাইসেন্সিং চুক্তিতে কাজ করি, যাতে আপনি পান অরিজিনাল আপডেট, GPL-কমপ্লায়েন্ট ফাইল এবং নিরাপদ ইনস্টলেশন। কোনো nulled বা ক্র্যাকড প্রোডাক্ট আমরা বিক্রি করি না — কারণ আপনার ওয়েবসাইটের নিরাপত্তাই আমাদের অগ্রাধিকার।', 'prolex' ); ?></p>
			</div>
			<div>
				<h2><?php esc_html_e( 'আমাদের মিশন', 'prolex' ); ?></h2>
				<p><?php esc_html_e( 'বাংলাদেশসহ পুরো বাংলাভাষী কমিউনিটিতে প্রিমিয়াম-গ্রেড ওয়েব টুলসের প্রবেশাধিকার সহজ করা — যাতে যে কেউ পেশাদার, দ্রুতগতির ও SEO-অপ্টিমাইজড ওয়েবসাইট বানাতে পারেন কোনো ভাষাগত বা আর্থিক বাধা ছাড়াই।', 'prolex' ); ?></p>
				<h2 style="margin-top:1.5rem"><?php esc_html_e( 'আমাদের ভিশন', 'prolex' ); ?></h2>
				<p><?php esc_html_e( 'দক্ষিণ এশিয়ার এক নম্বর বাংলা WordPress ইকোসিস্টেম গড়ে তোলা — যেখানে শিক্ষা, প্রোডাক্ট, কমিউনিটি ও সাপোর্ট — সবকিছু একই ছাদের নিচে পাওয়া যাবে।', 'prolex' ); ?></p>
			</div>
		</div>
	</section>

	<section class="epbd-about__why">
		<div class="container">
			<h2 class="epbd-about__h2"><?php esc_html_e( 'কেন গ্রাহকরা আমাদের বেছে নেন', 'prolex' ); ?></h2>
			<div class="epbd-about__features">
				<div class="epbd-feature"><h3>✅ <?php esc_html_e( '১০০% অরিজিনাল লাইসেন্স', 'prolex' ); ?></h3><p><?php esc_html_e( 'ডেভেলপার-অথরাইজড লাইসেন্স কী — সরাসরি আপডেট ও সাপোর্ট পাবেন বছরজুড়ে।', 'prolex' ); ?></p></div>
				<div class="epbd-feature"><h3>⚡ <?php esc_html_e( 'তাৎক্ষণিক ডেলিভারি', 'prolex' ); ?></h3><p><?php esc_html_e( 'পেমেন্ট কনফার্ম হওয়ার সাথে সাথেই অটোমেটিক ডাউনলোড লিংক ও লাইসেন্স কী পাঠানো হয়।', 'prolex' ); ?></p></div>
				<div class="epbd-feature"><h3>🇧🇩 <?php esc_html_e( '১০০% বাংলা সাপোর্ট', 'prolex' ); ?></h3><p><?php esc_html_e( 'WhatsApp, ফোন ও ইমেইলে বাংলায় টেকনিক্যাল সহায়তা — যেকোনো সমস্যায় দ্রুত সমাধান।', 'prolex' ); ?></p></div>
				<div class="epbd-feature"><h3>💰 <?php esc_html_e( 'রিফান্ড গ্যারান্টি', 'prolex' ); ?></h3><p><?php esc_html_e( 'লাইসেন্স অ্যাক্টিভেট না হলে ৩০ দিনের মধ্যে ১০০% রিফান্ড — কোনো প্রশ্ন ছাড়া।', 'prolex' ); ?></p></div>
				<div class="epbd-feature"><h3>🔒 <?php esc_html_e( 'সিকিউর পেমেন্ট', 'prolex' ); ?></h3><p><?php esc_html_e( 'bKash, Nagad, Rocket, ব্যাংক ট্রান্সফার ও কার্ড — সব নিরাপদ পেমেন্ট গেটওয়ে সাপোর্টেড।', 'prolex' ); ?></p></div>
				<div class="epbd-feature"><h3>🔄 <?php esc_html_e( 'লাইফটাইম আপডেট', 'prolex' ); ?></h3><p><?php esc_html_e( 'অধিকাংশ প্রোডাক্টে লাইফটাইম আপডেট — একবার কিনে চিরদিন ব্যবহার করুন।', 'prolex' ); ?></p></div>
			</div>
		</div>
	</section>

	<section class="epbd-about__values">
		<div class="container">
			<h2 class="epbd-about__h2"><?php esc_html_e( 'আমাদের মূলনীতি', 'prolex' ); ?></h2>
			<ol class="epbd-about__values-list">
				<li><strong><?php esc_html_e( 'সততা:', 'prolex' ); ?></strong> <?php esc_html_e( 'যা প্রতিশ্রুতি দিই, তাই পৌঁছে দিই — কোনো লুকানো শর্ত বা ছোট-হরফের ফাঁদ নেই।', 'prolex' ); ?></li>
				<li><strong><?php esc_html_e( 'মান:', 'prolex' ); ?></strong> <?php esc_html_e( 'প্রতিটি প্রোডাক্ট আমাদের টিম যাচাই করার পরই স্টোরে যুক্ত হয়।', 'prolex' ); ?></li>
				<li><strong><?php esc_html_e( 'গ্রাহকসেবা:', 'prolex' ); ?></strong> <?php esc_html_e( 'গ্রাহকের সন্তুষ্টি আমাদের সফলতার একমাত্র মাপকাঠি।', 'prolex' ); ?></li>
				<li><strong><?php esc_html_e( 'কমিউনিটি:', 'prolex' ); ?></strong> <?php esc_html_e( 'আমরা বিনামূল্যে টিউটোরিয়াল, গাইড ও কনসালটেশনের মাধ্যমে বাংলা WordPress কমিউনিটিকে সমৃদ্ধ করি।', 'prolex' ); ?></li>
			</ol>
		</div>
	</section>

	<section class="epbd-about__cta-band">
		<div class="container">
			<h2><?php esc_html_e( 'যেকোনো প্রশ্ন? আমরা আছি পাশে।', 'prolex' ); ?></h2>
			<p><?php esc_html_e( 'প্রোডাক্ট বাছাই, ইনস্টলেশন বা কাস্টমাইজেশন — যেকোনো বিষয়ে বিনামূল্যে পরামর্শ নিন।', 'prolex' ); ?></p>
			<div class="epbd-about__contact-grid">
				<a class="epbd-contact-card" href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ); ?>"><span>📞</span><strong><?php esc_html_e( 'ফোন', 'prolex' ); ?></strong><span><?php echo esc_html( $phone ); ?></span></a>
				<a class="epbd-contact-card" href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener"><span>💬</span><strong><?php esc_html_e( 'WhatsApp', 'prolex' ); ?></strong><span><?php echo esc_html( $phone ); ?></span></a>
				<div class="epbd-contact-card"><span>📍</span><strong><?php esc_html_e( 'ঠিকানা', 'prolex' ); ?></strong><span><?php esc_html_e( 'নালিতাবাড়ী, শেরপুর, ময়মনসিংহ', 'prolex' ); ?></span></div>
			</div>
		</div>
	</section>

</main>

<style>
/* Themes Plugin About — Midnight Glass theme match */
.epbd-about{background:var(--color-bg);color:var(--color-text)}
.epbd-about .container{max-width:1180px;margin:0 auto;padding:0 20px}
.epbd-about__hero{position:relative;padding:72px 0 48px;text-align:center;background:var(--gradient-hero),var(--color-bg);border-bottom:1px solid var(--color-border)}
.epbd-about__hero .eyebrow{text-transform:uppercase;letter-spacing:.14em;font-size:.8rem;color:var(--color-primary);font-weight:600;margin:0 0 12px}
.epbd-about__title{font-size:clamp(1.9rem,3.6vw,2.8rem);line-height:1.25;margin:0 0 16px;font-weight:700;background:var(--gradient-brand);-webkit-background-clip:text;background-clip:text;color:transparent}
.epbd-about__lead{max-width:780px;margin:0 auto 26px;font-size:1.08rem;line-height:1.8;color:var(--color-text-muted)}
.epbd-about__cta{display:flex;gap:12px;justify-content:center;flex-wrap:wrap}
.epbd-about__stats{padding:44px 0;background:var(--color-surface);border-top:1px solid var(--color-border);border-bottom:1px solid var(--color-border)}
.epbd-about__stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:20px;text-align:center}
.epbd-stat{padding:18px 12px;background:oklch(1 0 0 / 0.03);border:1px solid var(--color-border);border-radius:var(--radius-lg);backdrop-filter:blur(8px)}
.epbd-stat__num{display:block;font-size:clamp(1.7rem,2.6vw,2.2rem);font-weight:800;background:var(--gradient-brand);-webkit-background-clip:text;background-clip:text;color:transparent}
.epbd-stat__label{display:block;margin-top:6px;color:var(--color-text-muted);font-size:.92rem}
.epbd-about__story,.epbd-about__why,.epbd-about__values{padding:64px 0}
.epbd-about__two-col{display:grid;grid-template-columns:1fr 1fr;gap:36px}
.epbd-about__two-col>div{background:oklch(1 0 0 / 0.03);border:1px solid var(--color-border);border-radius:var(--radius-lg);padding:28px;backdrop-filter:blur(10px)}
.epbd-about__two-col h2{font-size:1.45rem;margin:0 0 12px;color:var(--color-text)}
.epbd-about__two-col p{line-height:1.85;color:var(--color-text-muted);margin:0 0 12px}
.epbd-about__h2{text-align:center;font-size:clamp(1.5rem,2.4vw,1.95rem);margin:0 0 32px;color:var(--color-text)}
.epbd-about__features{display:grid;grid-template-columns:repeat(3,1fr);gap:20px}
.epbd-feature{background:oklch(1 0 0 / 0.04);border:1px solid var(--color-border);border-radius:var(--radius-lg);padding:24px;backdrop-filter:blur(10px);transition:transform .2s ease,border-color .2s ease,box-shadow .2s ease}
.epbd-feature:hover{transform:translateY(-3px);border-color:var(--color-primary);box-shadow:var(--shadow-glow)}
.epbd-feature h3{margin:0 0 8px;font-size:1.05rem;color:var(--color-text)}
.epbd-feature p{margin:0;color:var(--color-text-muted);line-height:1.7;font-size:.95rem}
.epbd-about__values{background:var(--color-surface);border-top:1px solid var(--color-border);border-bottom:1px solid var(--color-border)}
.epbd-about__values-list{max-width:820px;margin:0 auto;padding-left:1.2rem;line-height:1.95;color:var(--color-text-muted)}
.epbd-about__values-list li{margin-bottom:10px}
.epbd-about__values-list li::marker{color:var(--color-primary)}
.epbd-about__cta-band{padding:60px 0;text-align:center;background:var(--gradient-brand);color:#fff;position:relative;overflow:hidden}
.epbd-about__cta-band::before{content:"";position:absolute;inset:0;background:radial-gradient(ellipse at top,oklch(1 0 0 / 0.15),transparent 60%);pointer-events:none}
.epbd-about__cta-band>*{position:relative}
.epbd-about__cta-band h2{margin:0 0 8px;font-size:clamp(1.5rem,2.4vw,1.95rem);color:#fff}
.epbd-about__cta-band p{margin:0 0 26px;opacity:.95;color:#fff}
.epbd-about__contact-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;max-width:860px;margin:0 auto}
.epbd-contact-card{display:flex;flex-direction:column;align-items:center;gap:6px;background:oklch(1 0 0 / 0.12);border:1px solid oklch(1 0 0 / 0.22);backdrop-filter:blur(8px);color:#fff;padding:20px 14px;border-radius:var(--radius-lg);text-decoration:none;transition:background .18s ease,transform .18s ease}
.epbd-contact-card:hover{background:oklch(1 0 0 / 0.22);color:#fff;transform:translateY(-2px)}
.epbd-contact-card span:first-child{font-size:1.5rem}
.epbd-contact-card strong{font-size:.95rem}
.epbd-contact-card span:last-child{font-size:.9rem;opacity:.92}
@media (max-width:820px){
	.epbd-about__two-col,.epbd-about__features,.epbd-about__contact-grid{grid-template-columns:1fr}
	.epbd-about__stats-grid{grid-template-columns:repeat(2,1fr)}
}
</style>

<?php
get_footer();

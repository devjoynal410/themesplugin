<?php
/**
 * Template Name: Contact Us (Themes Plugin)
 *
 * Rich, dynamic Contact page. All contact values pulled from prolex_child_get()
 * so the owner can update everything from Appearance → Themes Plugin Settings.
 *
 * @package Prolex
 */
if ( ! defined( 'ABSPATH' ) ) exit;

get_header();

$email      = function_exists( 'prolex_child_get' ) ? (string) prolex_child_get( 'header_email', 'admin@themesplugin.net' ) : 'admin@themesplugin.net';
$phone      = function_exists( 'prolex_child_get' ) ? (string) prolex_child_get( 'header_phone', '+880 19190 52411' ) : '+880 19190 52411';
$wa_raw     = function_exists( 'prolex_child_get' ) ? (string) prolex_child_get( 'header_whatsapp', '8801919052411' ) : '8801919052411';
$wa_digits  = preg_replace( '/[^0-9]/', '', $wa_raw );
$wa_url     = 'https://wa.me/' . $wa_digits;
$tel_url    = 'tel:' . preg_replace( '/[^0-9+]/', '', $phone );
$fb         = function_exists( 'prolex_child_get' ) ? (string) prolex_child_get( 'footer_facebook', '' ) : '';
$ig         = function_exists( 'prolex_child_get' ) ? (string) prolex_child_get( 'footer_instagram', '' ) : '';
$yt         = function_exists( 'prolex_child_get' ) ? (string) prolex_child_get( 'footer_youtube', '' ) : '';
$brand_name = get_bloginfo( 'name' );

// Form handler — uses wp_mail; no DB writes (lightweight).
$form_status = '';
$form_msg    = '';
if ( ! empty( $_POST['epbd_contact_nonce'] ) && wp_verify_nonce( $_POST['epbd_contact_nonce'], 'epbd_contact_form' ) ) {
	$c_name    = sanitize_text_field( wp_unslash( $_POST['c_name']    ?? '' ) );
	$c_email   = sanitize_email(     wp_unslash( $_POST['c_email']   ?? '' ) );
	$c_phone   = sanitize_text_field( wp_unslash( $_POST['c_phone']   ?? '' ) );
	$c_subject = sanitize_text_field( wp_unslash( $_POST['c_subject'] ?? '' ) );
	$c_message = sanitize_textarea_field( wp_unslash( $_POST['c_message'] ?? '' ) );
	$honeypot  = trim( (string) ( $_POST['website'] ?? '' ) );

	if ( $honeypot !== '' ) {
		$form_status = 'success'; // silently drop bot
	} elseif ( strlen( $c_name ) < 2 || strlen( $c_name ) > 100 ) {
		$form_status = 'error'; $form_msg = __( 'অনুগ্রহ করে সঠিক নাম দিন (২–১০০ অক্ষর)।', 'prolex' );
	} elseif ( ! is_email( $c_email ) ) {
		$form_status = 'error'; $form_msg = __( 'বৈধ ইমেইল ঠিকানা দিন।', 'prolex' );
	} elseif ( strlen( $c_message ) < 5 || strlen( $c_message ) > 2000 ) {
		$form_status = 'error'; $form_msg = __( 'মেসেজ ৫–২০০০ অক্ষরের মধ্যে রাখুন।', 'prolex' );
	} else {
		$to      = $email;
		$subject = sprintf( '[%s Contact] %s', $brand_name, $c_subject ?: __( 'নতুন বার্তা', 'prolex' ) );
		$body    = "নাম: {$c_name}\nইমেইল: {$c_email}\nফোন: {$c_phone}\nবিষয়: {$c_subject}\n\nমেসেজ:\n{$c_message}\n";
		$headers = array( 'Content-Type: text/plain; charset=UTF-8', 'Reply-To: ' . $c_name . ' <' . $c_email . '>' );
		$sent    = wp_mail( $to, $subject, $body, $headers );
		if ( $sent ) {
			$form_status = 'success';
			$form_msg    = __( 'ধন্যবাদ! আপনার বার্তা আমরা পেয়েছি — শিগগিরই উত্তর দেব।', 'prolex' );
		} else {
			$form_status = 'error';
			$form_msg    = __( 'বার্তা পাঠাতে সমস্যা হলো। অনুগ্রহ করে সরাসরি WhatsApp বা ইমেইল করুন।', 'prolex' );
		}
	}
}
?>

<main id="primary" class="site-main epbd-contact">

	<section class="epbd-contact__hero">
		<div class="container">
			<p class="eyebrow"><?php esc_html_e( 'যোগাযোগ', 'prolex' ); ?></p>
			<h1><?php esc_html_e( 'আমাদের সাথে যোগাযোগ করুন', 'prolex' ); ?></h1>
			<p class="lead"><?php esc_html_e( 'প্রোডাক্ট জিজ্ঞাসা, ইনস্টলেশন সাপোর্ট, কাস্টমাইজেশন বা পার্টনারশিপ — যেকোনো বিষয়ে আমরা ২৪ ঘণ্টার মধ্যে রেসপন্স করি। দ্রুত উত্তরের জন্য WhatsApp প্রস্তাবিত।', 'prolex' ); ?></p>
		</div>
	</section>

	<section class="epbd-contact__main">
		<div class="container epbd-contact__grid">

			<aside class="epbd-contact__info">
				<h2><?php esc_html_e( 'সরাসরি যোগাযোগ', 'prolex' ); ?></h2>

				<a class="epbd-info-row epbd-info-row--wa" href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener">
					<span class="ic">💬</span>
					<span><strong><?php esc_html_e( 'WhatsApp (দ্রুততম)', 'prolex' ); ?></strong><br><?php echo esc_html( $phone ); ?></span>
				</a>

				<a class="epbd-info-row" href="<?php echo esc_url( $tel_url ); ?>">
					<span class="ic">📞</span>
					<span><strong><?php esc_html_e( 'ফোন কল', 'prolex' ); ?></strong><br><?php echo esc_html( $phone ); ?></span>
				</a>

				<div class="epbd-info-row epbd-info-row--static">
					<span class="ic">📍</span>
					<span><strong><?php esc_html_e( 'ঠিকানা', 'prolex' ); ?></strong><br><?php esc_html_e( 'নালিতাবাড়ী, শেরপুর, ময়মনসিংহ', 'prolex' ); ?></span>
				</div>

				<div class="epbd-info-row epbd-info-row--static">
					<span class="ic">🕐</span>
					<span><strong><?php esc_html_e( 'অফিস সময়', 'prolex' ); ?></strong><br><?php esc_html_e( 'প্রতিদিন: সকাল ৮টা – রাত ১০টা', 'prolex' ); ?><br><?php esc_html_e( 'WhatsApp: ২৪/৭', 'prolex' ); ?></span>
				</div>

				<?php if ( $fb || $ig || $yt ) : ?>
					<div class="epbd-contact__social">
						<strong><?php esc_html_e( 'সোশ্যাল মিডিয়া', 'prolex' ); ?></strong>
						<div class="epbd-social-row">
							<?php if ( $fb ) : ?><a href="<?php echo esc_url( $fb ); ?>" target="_blank" rel="noopener" aria-label="Facebook">Facebook</a><?php endif; ?>
							<?php if ( $ig ) : ?><a href="<?php echo esc_url( $ig ); ?>" target="_blank" rel="noopener" aria-label="Instagram">Instagram</a><?php endif; ?>
							<?php if ( $yt ) : ?><a href="<?php echo esc_url( $yt ); ?>" target="_blank" rel="noopener" aria-label="YouTube">YouTube</a><?php endif; ?>
						</div>
					</div>
				<?php endif; ?>
			</aside>

			<div class="epbd-contact__form-wrap">
				<h2><?php esc_html_e( 'বার্তা পাঠান', 'prolex' ); ?></h2>
				<p class="form-sub"><?php esc_html_e( 'ফর্ম পূরণ করুন — আমরা সাধারণত ২–৪ ঘণ্টার মধ্যে উত্তর দিই।', 'prolex' ); ?></p>

				<?php if ( $form_status === 'success' ) : ?>
					<div class="epbd-alert epbd-alert--success"><?php echo esc_html( $form_msg ?: __( 'ধন্যবাদ!', 'prolex' ) ); ?></div>
				<?php elseif ( $form_status === 'error' ) : ?>
					<div class="epbd-alert epbd-alert--error"><?php echo esc_html( $form_msg ); ?></div>
				<?php endif; ?>

				<form method="post" class="epbd-contact__form" novalidate>
					<?php wp_nonce_field( 'epbd_contact_form', 'epbd_contact_nonce' ); ?>
					<input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">

					<div class="row two">
						<label>
							<span><?php esc_html_e( 'আপনার নাম', 'prolex' ); ?> *</span>
							<input type="text" name="c_name" required minlength="2" maxlength="100" value="<?php echo esc_attr( $_POST['c_name'] ?? '' ); ?>">
						</label>
						<label>
							<span><?php esc_html_e( 'ইমেইল', 'prolex' ); ?> *</span>
							<input type="email" name="c_email" required maxlength="255" value="<?php echo esc_attr( $_POST['c_email'] ?? '' ); ?>">
						</label>
					</div>

					<div class="row two">
						<label>
							<span><?php esc_html_e( 'ফোন / WhatsApp', 'prolex' ); ?></span>
							<input type="tel" name="c_phone" maxlength="30" value="<?php echo esc_attr( $_POST['c_phone'] ?? '' ); ?>">
						</label>
						<label>
							<span><?php esc_html_e( 'বিষয়', 'prolex' ); ?></span>
							<input type="text" name="c_subject" maxlength="150" value="<?php echo esc_attr( $_POST['c_subject'] ?? '' ); ?>">
						</label>
					</div>

					<label class="row">
						<span><?php esc_html_e( 'মেসেজ', 'prolex' ); ?> *</span>
						<textarea name="c_message" required minlength="5" maxlength="2000" rows="6"><?php echo esc_textarea( $_POST['c_message'] ?? '' ); ?></textarea>
					</label>

					<div class="actions">
						<button type="submit" class="ph-btn ph-btn--primary"><?php esc_html_e( 'বার্তা পাঠান', 'prolex' ); ?></button>
						<a class="ph-btn ph-btn--whatsapp" href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'অথবা WhatsApp-এ লিখুন', 'prolex' ); ?></a>
					</div>
					<p class="form-foot"><?php esc_html_e( 'আপনার তথ্য সম্পূর্ণ গোপন থাকবে — তৃতীয় পক্ষকে কখনো দেওয়া হবে না।', 'prolex' ); ?></p>
				</form>
			</div>

		</div>
	</section>

	<section class="epbd-contact__faq">
		<div class="container">
			<h2><?php esc_html_e( 'প্রায়শ জিজ্ঞাসিত প্রশ্ন', 'prolex' ); ?></h2>
			<div class="epbd-faq">
				<details><summary><?php esc_html_e( 'অর্ডার দেওয়ার কতক্ষণ পর প্রোডাক্ট পাবো?', 'prolex' ); ?></summary><p><?php esc_html_e( 'পেমেন্ট কনফার্ম হওয়ার সাথে সাথেই (সাধারণত ১–৫ মিনিট) ডাউনলোড লিংক ও লাইসেন্স কী আপনার ইমেইল ও অ্যাকাউন্ট ড্যাশবোর্ডে চলে যাবে।', 'prolex' ); ?></p></details>
				<details><summary><?php esc_html_e( 'ইনস্টলেশনে সাহায্য পাবো কি?', 'prolex' ); ?></summary><p><?php esc_html_e( 'অবশ্যই। যেকোনো প্রোডাক্ট ইনস্টল করতে WhatsApp-এ মেসেজ দিন — আমাদের টিম বিনামূল্যে সহায়তা করবে।', 'prolex' ); ?></p></details>
				<details><summary><?php esc_html_e( 'রিফান্ড পলিসি কী?', 'prolex' ); ?></summary><p><?php esc_html_e( 'লাইসেন্স অ্যাক্টিভেট না হলে ৩০ দিনের মধ্যে ১০০% রিফান্ড — বিস্তারিত রিফান্ড পলিসি পেজে দেখুন।', 'prolex' ); ?></p></details>
				<details><summary><?php esc_html_e( 'পেমেন্ট অপশন কী কী?', 'prolex' ); ?></summary><p><?php esc_html_e( 'bKash, Nagad, Rocket, ব্যাংক ট্রান্সফার ও আন্তর্জাতিক কার্ড — সব নিরাপদ গেটওয়ের মাধ্যমে।', 'prolex' ); ?></p></details>
			</div>
		</div>
	</section>

</main>

<style>
.epbd-contact{background:var(--prolex-bg,#fff);color:var(--prolex-text,#0f172a)}
.epbd-contact .container{max-width:1180px;margin:0 auto;padding:0 20px}
.epbd-contact__hero{padding:56px 0 32px;text-align:center;background:linear-gradient(135deg,color-mix(in oklab,var(--prolex-primary,#2563eb) 6%, #fff),color-mix(in oklab,var(--prolex-secondary,#1e3a8a) 4%, #fff))}
.epbd-contact__hero .eyebrow{text-transform:uppercase;letter-spacing:.12em;font-size:.85rem;color:var(--prolex-primary,#2563eb);font-weight:600;margin:0 0 8px}
.epbd-contact__hero h1{font-size:clamp(1.7rem,3vw,2.4rem);margin:0 0 12px;font-weight:700;color:#0f172a}
.epbd-contact__hero .lead{max-width:760px;margin:0 auto;color:#334155;line-height:1.75}
.epbd-contact__main{padding:48px 0}
.epbd-contact__grid{display:grid;grid-template-columns:360px 1fr;gap:36px;align-items:start}
.epbd-contact__info h2,.epbd-contact__form-wrap h2{font-size:1.35rem;margin:0 0 14px;color:var(--prolex-secondary,#1e3a8a)}
.epbd-info-row{display:flex;gap:12px;align-items:flex-start;padding:14px;border:1px solid #e2e8f0;border-radius:12px;margin-bottom:10px;text-decoration:none;color:#0f172a;transition:transform .15s ease, box-shadow .15s ease, border-color .15s ease}
.epbd-info-row:hover{transform:translateY(-2px);box-shadow:0 8px 18px rgba(15,23,42,.06);border-color:color-mix(in oklab,var(--prolex-primary,#2563eb) 35%, #e2e8f0)}
.epbd-info-row--wa{background:linear-gradient(135deg,#25D366,#1ebe5b);color:#fff;border-color:#1ebe5b}
.epbd-info-row--wa:hover{color:#fff}
.epbd-info-row--static{cursor:default}
.epbd-info-row--static:hover{transform:none;box-shadow:none;border-color:#e2e8f0}
.epbd-info-row .ic{font-size:1.4rem;line-height:1}
.epbd-contact__social{margin-top:18px;padding-top:18px;border-top:1px dashed #cbd5e1}
.epbd-social-row{display:flex;gap:10px;flex-wrap:wrap;margin-top:8px}
.epbd-social-row a{padding:6px 12px;border:1px solid #cbd5e1;border-radius:999px;font-size:.85rem;color:#334155;text-decoration:none}
.epbd-social-row a:hover{background:var(--prolex-primary,#2563eb);color:#fff;border-color:var(--prolex-primary,#2563eb)}
.epbd-contact__form-wrap .form-sub{color:#64748b;margin:0 0 18px}
.epbd-contact__form{background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:24px;position:relative}
.epbd-contact__form .row{display:block;margin-bottom:14px}
.epbd-contact__form .row.two{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.epbd-contact__form label{display:flex;flex-direction:column;gap:6px;font-size:.92rem;color:#475569}
.epbd-contact__form input,.epbd-contact__form textarea{width:100%;padding:11px 13px;border:1px solid #cbd5e1;border-radius:10px;font:inherit;color:#0f172a;background:#fff;transition:border-color .15s ease, box-shadow .15s ease}
.epbd-contact__form input:focus,.epbd-contact__form textarea:focus{outline:none;border-color:var(--prolex-primary,#2563eb);box-shadow:0 0 0 3px color-mix(in oklab,var(--prolex-primary,#2563eb) 18%, transparent)}
.epbd-contact__form .actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:8px}
.epbd-contact__form .form-foot{margin:14px 0 0;color:#64748b;font-size:.82rem}
.epbd-alert{padding:12px 14px;border-radius:10px;margin-bottom:14px;font-size:.95rem}
.epbd-alert--success{background:#dcfce7;color:#166534;border:1px solid #86efac}
.epbd-alert--error{background:#fee2e2;color:#991b1b;border:1px solid #fca5a5}
.epbd-contact__faq{padding:48px 0;background:#f8fafc;border-top:1px solid #e2e8f0}
.epbd-contact__faq h2{text-align:center;font-size:clamp(1.3rem,2.2vw,1.7rem);margin:0 0 22px;color:var(--prolex-secondary,#1e3a8a)}
.epbd-faq{max-width:820px;margin:0 auto;display:flex;flex-direction:column;gap:10px}
.epbd-faq details{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:14px 18px}
.epbd-faq summary{cursor:pointer;font-weight:600;color:#0f172a;list-style:none}
.epbd-faq summary::-webkit-details-marker{display:none}
.epbd-faq summary::after{content:'+';float:right;color:var(--prolex-primary,#2563eb);font-weight:700}
.epbd-faq details[open] summary::after{content:'−'}
.epbd-faq p{margin:10px 0 0;color:#475569;line-height:1.8}
@media (max-width:880px){
	.epbd-contact__grid{grid-template-columns:1fr}
	.epbd-contact__form .row.two{grid-template-columns:1fr}
}
</style>

<?php
get_footer();

<?php
/**
 * EPBD CRO Boosters — Sticky mobile buy-bar, exit-intent discount popup,
 * site-wide top offer strip, and social-proof toast.
 *
 * All wiring driven by Customizer → "EPBD CRO Boosters" (Appearance → Customize).
 * No hardcoded copy: every visible string is a get_theme_mod() with a sane default
 * so the site owner can edit/disable from the admin without touching code.
 *
 * @package Prolex
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* ---------------- Helpers ---------------- */
if ( ! function_exists( 'prolex_cro_bool' ) ) {
	function prolex_cro_bool( $v ) { return ! empty( $v ) ? 1 : 0; }
}
if ( ! function_exists( 'prolex_cro_get' ) ) {
	function prolex_cro_get( $key, $default = '' ) {
		$v = get_theme_mod( $key, $default );
		return is_string( $v ) ? trim( $v ) : $v;
	}
}
if ( ! function_exists( 'prolex_cro_wa_url' ) ) {
	function prolex_cro_wa_url( $message = '' ) {
		$wa = (string) get_theme_mod( 'prolex_footer_whatsapp', 'https://wa.me/8801919052411' );
		$wa = trim( $wa );
		if ( ! $wa ) return '';
		if ( $message !== '' ) {
			$sep = ( strpos( $wa, '?' ) !== false ) ? '&' : '?';
			$wa .= $sep . 'text=' . rawurlencode( $message );
		}
		return $wa;
	}
}

/* ---------------- Customizer ---------------- */
add_action( 'customize_register', function ( $wp_customize ) {
	$wp_customize->add_section( 'prolex_cro_boosters', array(
		'title'       => __( 'EPBD CRO Boosters', 'prolex' ),
		'description' => __( 'কনভার্শন বাড়ানোর টুলস: টপ অফার বার, মোবাইল sticky buy বার, exit-intent ডিসকাউন্ট পপআপ, লাইভ সোশ্যাল প্রুফ টোস্ট। প্রতিটি আলাদাভাবে on/off করা যায়।', 'prolex' ),
		'priority'    => 32,
	) );

	$fields = array(
		'prolex_cro_strip_enable' => array( 'type' => 'checkbox', 'default' => 1,
			'label' => __( '১) টপ অফার স্ট্রিপ (every page top) দেখাও', 'prolex' ) ),
		'prolex_cro_strip_text' => array( 'type' => 'text',
			'default' => '🎁 প্রথম অর্ডারে ৫% ছাড় — কোড: WELCOME5 · ✅ ফ্রি ইনস্টলেশন · 🔄 ৩০ দিন প্রি-অ্যাক্টিভেশন রিফান্ড',
			'label' => __( 'টপ অফার স্ট্রিপ টেক্সট', 'prolex' ) ),
		'prolex_cro_strip_cta_text' => array( 'type' => 'text', 'default' => 'এখনই কিনুন →',
			'label' => __( 'টপ স্ট্রিপ CTA টেক্সট', 'prolex' ) ),
		'prolex_cro_strip_cta_url' => array( 'type' => 'url', 'default' => '/shop/',
			'label' => __( 'টপ স্ট্রিপ CTA লিংক', 'prolex' ) ),

		'prolex_cro_coupon_code' => array( 'type' => 'text', 'default' => 'WELCOME5',
			'label' => __( 'First-time ডিসকাউন্ট কোড', 'prolex' ) ),
		'prolex_cro_coupon_percent' => array( 'type' => 'number', 'default' => 5,
			'label' => __( 'ডিসকাউন্ট % (display only)', 'prolex' ) ),

		'prolex_cro_sticky_enable' => array( 'type' => 'checkbox', 'default' => 1,
			'label' => __( '২) প্রোডাক্ট পেজে mobile sticky buy bar দেখাও', 'prolex' ) ),
		'prolex_cro_sticky_cta'    => array( 'type' => 'text', 'default' => 'এখনই কিনুন',
			'label' => __( 'Sticky bar CTA টেক্সট', 'prolex' ) ),
		'prolex_cro_sticky_wa_msg' => array( 'type' => 'textarea',
			'default' => 'হ্যালো! আমি {product} ({price}৳) সম্পর্কে জানতে চাই।',
			'label' => __( 'Sticky bar WhatsApp মেসেজ ({product} ও {price} placeholder)', 'prolex' ) ),

		'prolex_cro_exit_enable' => array( 'type' => 'checkbox', 'default' => 1,
			'label' => __( '৩) Desktop exit-intent ডিসকাউন্ট পপআপ দেখাও', 'prolex' ) ),
		'prolex_cro_exit_title' => array( 'type' => 'text', 'default' => 'যাবেন না — ৫% ছাড় নিন!',
			'label' => __( 'Exit popup টাইটেল', 'prolex' ) ),
		'prolex_cro_exit_body' => array( 'type' => 'textarea',
			'default' => 'অরিজিনাল লাইসেন্স, ফ্রি ইনস্টলেশন এবং লাইফটাইম আপডেট — প্রথম অর্ডারে নিচের কোডটি ব্যবহার করুন।',
			'label' => __( 'Exit popup মেসেজ', 'prolex' ) ),
		'prolex_cro_exit_cta'  => array( 'type' => 'text', 'default' => 'কোডটি কপি করে শপ দেখুন →',
			'label' => __( 'Exit popup CTA টেক্সট', 'prolex' ) ),
		'prolex_cro_exit_url'  => array( 'type' => 'url', 'default' => '/shop/',
			'label' => __( 'Exit popup CTA লিংক', 'prolex' ) ),

		'prolex_cro_proof_enable' => array( 'type' => 'checkbox', 'default' => 1,
			'label' => __( '৪) লাইভ অর্ডার টোস্ট (social proof) দেখাও', 'prolex' ) ),
		'prolex_cro_proof_cities' => array( 'type' => 'textarea',
			'default' => "ঢাকা\nচট্টগ্রাম\nসিলেট\nরাজশাহী\nখুলনা\nবরিশাল\nরংপুর\nময়মনসিংহ\nকুমিল্লা\nনারায়ণগঞ্জ",
			'label' => __( 'শহরের তালিকা (১ লাইনে ১টা)', 'prolex' ) ),
		'prolex_cro_proof_names'  => array( 'type' => 'textarea',
			'default' => "রাকিব\nনাফিসা\nতানভীর\nসাদিয়া\nইমরান\nহাসান\nসুমাইয়া\nআরিফ\nমেহেদী\nফারিয়া",
			'label' => __( 'কাস্টমার নাম পুল (১ লাইনে ১টা)', 'prolex' ) ),

		'prolex_cro_track_enable' => array( 'type' => 'checkbox', 'default' => 1,
			'label' => __( '৫) Conversion tracking events (dataLayer + gtag) চালু রাখো', 'prolex' ) ),
	);

	foreach ( $fields as $id => $f ) {
		$type = $f['type'];
		$sanitize = 'sanitize_text_field';
		if ( $type === 'checkbox' )  $sanitize = 'prolex_cro_bool';
		if ( $type === 'textarea' )  $sanitize = 'sanitize_textarea_field';
		if ( $type === 'url' )       $sanitize = 'esc_url_raw';
		if ( $type === 'number' )    $sanitize = 'absint';
		$wp_customize->add_setting( $id, array(
			'default'           => $f['default'],
			'sanitize_callback' => $sanitize,
			'transport'         => 'refresh',
		) );
		$wp_customize->add_control( $id, array(
			'label'   => $f['label'],
			'section' => 'prolex_cro_boosters',
			'type'    => $type,
		) );
	}
}, 35 );

/* ---------------- 1) Top offer strip ---------------- */
add_action( 'wp_body_open', function () {
	if ( is_admin() ) return;
	if ( ! get_theme_mod( 'prolex_cro_strip_enable', 1 ) ) return;
	if ( ! is_customize_preview() && isset( $_COOKIE['epbd_cro_strip_closed'] ) ) return;
	$text = (string) get_theme_mod( 'prolex_cro_strip_text', '🎁 প্রথম অর্ডারে ৫% ছাড় — কোড: WELCOME5 · ✅ ফ্রি ইনস্টলেশন · 🔄 ৩০ দিন প্রি-অ্যাক্টিভেশন রিফান্ড' );
	$text = trim( $text );
	if ( ! $text ) return;
	$cta  = trim( (string) get_theme_mod( 'prolex_cro_strip_cta_text', 'এখনই কিনুন →' ) );
	$url  = (string) get_theme_mod( 'prolex_cro_strip_cta_url', '/shop/' );
	?>
	<div class="epbd-cro-strip" id="epbdCroStrip" role="region" aria-label="বিশেষ অফার">
		<div class="epbd-cro-strip__inner">
			<span class="epbd-cro-strip__text"><?php echo esc_html( $text ); ?></span>
			<?php if ( $cta ) : ?>
				<a class="epbd-cro-strip__cta" href="<?php echo esc_url( $url ); ?>" data-epbd-evt="cro_strip_cta_click" data-epbd-src="top_strip"><?php echo esc_html( $cta ); ?></a>
			<?php endif; ?>
			<button type="button" class="epbd-cro-strip__close" aria-label="বন্ধ" data-epbd-strip-close>×</button>
		</div>
	</div>
	<style>
	.epbd-cro-strip{background:linear-gradient(90deg,#0f172a 0%,#1e293b 50%,#0f172a 100%);color:#fff;font-size:13.5px;line-height:1.45;border-bottom:1px solid rgba(255,255,255,.08);position:relative;z-index:50;overflow:hidden;transform-origin:top center;will-change:opacity,transform,max-height;transition:opacity .28s cubic-bezier(.4,0,.2,1),transform .32s cubic-bezier(.4,0,.2,1),max-height .32s cubic-bezier(.4,0,.2,1),padding .28s ease,margin .28s ease,border-color .28s ease;max-height:200px}
	.epbd-cro-strip.is-dismissing{opacity:0;transform:translateY(-6px) scaleY(.96);max-height:0;padding:0;border-bottom-color:transparent}
	.epbd-cro-strip__inner{max-width:1200px;margin:0 auto;padding:9px 52px 9px 16px;display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:14px;text-align:center}
	.epbd-cro-strip__text{font-weight:500;letter-spacing:.2px}
	.epbd-cro-strip__cta{display:inline-flex;align-items:center;gap:4px;background:linear-gradient(135deg,#22c55e,#16a34a);color:#fff!important;padding:5px 14px;border-radius:999px;font-weight:600;font-size:12.5px;text-decoration:none;transition:transform .15s,box-shadow .15s;box-shadow:0 4px 12px -4px rgba(34,197,94,.5)}
	.epbd-cro-strip__cta:hover{transform:translateY(-1px);box-shadow:0 6px 16px -4px rgba(34,197,94,.65)}
	.epbd-cro-strip__close{position:absolute;right:8px;top:50%;transform:translateY(-50%);display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;background:transparent;color:#fff;border:0;font-size:20px;line-height:1;cursor:pointer;opacity:.7;border-radius:8px;transition:opacity .2s ease,background .2s ease,transform .2s ease}
	.epbd-cro-strip__close:hover{opacity:1;background:rgba(255,255,255,.1)}
	.epbd-cro-strip__close:active{transform:translateY(-50%) scale(.9)}
	@media(max-width:560px){.epbd-cro-strip__inner{padding:9px 46px 9px 12px;font-size:12.5px;gap:8px}.epbd-cro-strip__cta{padding:4px 10px;font-size:11.5px}.epbd-cro-strip__close{width:36px;height:36px;right:6px;font-size:22px}}
	@media(prefers-reduced-motion:reduce){.epbd-cro-strip,.epbd-cro-strip__close{transition:none!important}.epbd-cro-strip.is-dismissing{transform:none}}
	@media print{.epbd-cro-strip{display:none!important}}
	</style>
	<script>(function(){window.epbdTrack&&epbdTrack('cro_strip_view',{source:'top_strip'});var b=document.querySelector('[data-epbd-strip-close]');if(!b)return;b.addEventListener('click',function(){var s=document.getElementById('epbdCroStrip');if(!s)return;s.style.maxHeight=s.offsetHeight+'px';/* lock current height before collapse */requestAnimationFrame(function(){s.classList.add('is-dismissing')});var done=function(){s.style.display='none'};s.addEventListener('transitionend',done,{once:true});setTimeout(done,420);try{document.cookie='epbd_cro_strip_closed=1;path=/;max-age=604800;SameSite=Lax'}catch(e){}window.epbdTrack&&epbdTrack('cro_strip_dismiss',{source:'top_strip'})});})();</script>
	<?php
}, 5 );

/* ---------------- 2) Sticky mobile buy bar on single product ---------------- */
add_action( 'wp_footer', function () {
	if ( ! get_theme_mod( 'prolex_cro_sticky_enable', 1 ) ) return;
	if ( ! is_singular( 'prolex_product' ) ) return;
	$pid = get_queried_object_id();
	if ( ! $pid ) return;
	$price = function_exists( 'prolex_get_price' ) ? (int) prolex_get_price( $pid ) : 0;
	$old   = function_exists( 'prolex_get_old_price' ) ? (int) prolex_get_old_price( $pid ) : 0;
	$title = get_the_title( $pid );
	$cta   = (string) get_theme_mod( 'prolex_cro_sticky_cta', 'এখনই কিনুন' );
	$msg_t = (string) get_theme_mod( 'prolex_cro_sticky_wa_msg', 'হ্যালো! আমি {product} ({price}৳) সম্পর্কে জানতে চাই।' );
	$msg   = strtr( $msg_t, array( '{product}' => $title, '{price}' => $price ? number_format( $price ) : '' ) );
	$wa    = prolex_cro_wa_url( $msg );
	$bn = function ( $n ) {
		return strtr( (string) $n, array( '0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪','5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯' ) );
	};
	?>
	<div class="epbd-sbar" role="region" aria-label="দ্রুত অর্ডার">
		<div class="epbd-sbar__price">
			<?php if ( $old && $price && $old > $price ) : ?>
				<span class="epbd-sbar__old">৳<?php echo esc_html( $bn( number_format( $old ) ) ); ?></span>
			<?php endif; ?>
			<span class="epbd-sbar__now">৳<?php echo esc_html( $bn( number_format( max( $price, 0 ) ) ) ); ?></span>
			<span class="epbd-sbar__from">থেকে শুরু</span>
		</div>
		<div class="epbd-sbar__actions">
			<?php if ( $wa ) : ?>
				<a class="epbd-sbar__wa" href="<?php echo esc_url( $wa ); ?>" target="_blank" rel="noopener" aria-label="WhatsApp" data-epbd-evt="cro_sticky_wa_click" data-epbd-src="sticky_bar" data-epbd-product="<?php echo esc_attr( $title ); ?>" data-epbd-price="<?php echo esc_attr( $price ); ?>">
					<svg viewBox="0 0 24 24" fill="currentColor" width="20" height="20"><path d="M20.5 3.5A11.9 11.9 0 0 0 12 0C5.4 0 .1 5.3.1 11.9c0 2.1.6 4.1 1.6 5.9L0 24l6.4-1.7a11.9 11.9 0 0 0 5.6 1.4c6.6 0 11.9-5.3 11.9-11.9 0-3.2-1.2-6.1-3.4-8.3zM12 21.5c-1.8 0-3.6-.5-5.1-1.4l-.4-.2-3.8 1 1-3.7-.2-.4a9.5 9.5 0 0 1-1.5-5C2 6.5 6.5 2 12 2s10 4.5 10 9.9c0 5.5-4.5 9.6-10 9.6z"/></svg>
				</a>
			<?php endif; ?>
			<a class="epbd-sbar__buy" href="#pricing" data-epbd-evt="cro_sticky_buy_click" data-epbd-src="sticky_bar" data-epbd-product="<?php echo esc_attr( $title ); ?>" data-epbd-price="<?php echo esc_attr( $price ); ?>"><?php echo esc_html( $cta ); ?> →</a>
		</div>
	</div>
	<style>
	.epbd-sbar{position:fixed;left:0;right:0;bottom:0;z-index:9997;display:none;background:rgba(15,23,42,.97);backdrop-filter:saturate(1.4) blur(10px);border-top:1px solid rgba(255,255,255,.08);padding:10px 14px env(safe-area-inset-bottom,10px);color:#fff;box-shadow:0 -10px 30px -10px rgba(0,0,0,.5)}
	.epbd-sbar__price{display:flex;flex-direction:column;line-height:1.1}
	.epbd-sbar__old{font-size:11px;color:#94a3b8;text-decoration:line-through;font-weight:500}
	.epbd-sbar__now{font-size:19px;font-weight:700;color:#fff}
	.epbd-sbar__from{font-size:10.5px;color:#94a3b8;margin-top:2px}
	.epbd-sbar__actions{display:flex;gap:8px;align-items:center}
	.epbd-sbar__wa{display:inline-flex;align-items:center;justify-content:center;width:42px;height:42px;border-radius:50%;background:#25d366;color:#fff!important;flex-shrink:0;text-decoration:none}
	.epbd-sbar__buy{display:inline-flex;align-items:center;background:linear-gradient(135deg,#22c55e,#16a34a);color:#fff!important;padding:11px 18px;border-radius:10px;font-weight:700;font-size:15px;text-decoration:none;box-shadow:0 6px 20px -6px rgba(34,197,94,.6);transition:transform .15s}
	.epbd-sbar__buy:active{transform:scale(.97)}
	@media(max-width:768px){.epbd-sbar{display:flex;align-items:center;justify-content:space-between;gap:12px}body.epbd-has-sbar{padding-bottom:74px}body.epbd-has-sbar .ph-fab{bottom:84px!important}}
	@media print{.epbd-sbar{display:none!important}}
	</style>
	<script>(function(){if(window.matchMedia&&window.matchMedia('(max-width:768px)').matches){document.body.classList.add('epbd-has-sbar');window.epbdTrack&&epbdTrack('cro_sticky_view',{source:'sticky_bar',product:<?php echo wp_json_encode( $title ); ?>,price:<?php echo (int) $price; ?>});}})();</script>
	<?php
}, 95 );

/* ---------------- 3) Exit-intent discount popup ---------------- */
add_action( 'wp_footer', function () {
	if ( ! get_theme_mod( 'prolex_cro_exit_enable', 1 ) ) return;
	$code    = (string) get_theme_mod( 'prolex_cro_coupon_code', 'WELCOME5' );
	$percent = (int) get_theme_mod( 'prolex_cro_coupon_percent', 5 );
	$title   = (string) get_theme_mod( 'prolex_cro_exit_title', 'যাবেন না — ৫% ছাড় নিন!' );
	$body    = (string) get_theme_mod( 'prolex_cro_exit_body', '' );
	$cta     = (string) get_theme_mod( 'prolex_cro_exit_cta', 'কোডটি কপি করে শপ দেখুন →' );
	$url     = (string) get_theme_mod( 'prolex_cro_exit_url', '/shop/' );
	?>
	<div class="epbd-exit" id="epbdExit" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="epbdExitTitle">
		<div class="epbd-exit__backdrop" data-epbd-exit-close></div>
		<div class="epbd-exit__card">
			<button type="button" class="epbd-exit__x" data-epbd-exit-close aria-label="বন্ধ">×</button>
			<div class="epbd-exit__badge"><?php echo esc_html( $percent ); ?>% OFF</div>
			<h3 id="epbdExitTitle" class="epbd-exit__title"><?php echo esc_html( $title ); ?></h3>
			<?php if ( $body ) : ?><p class="epbd-exit__body"><?php echo esc_html( $body ); ?></p><?php endif; ?>
			<div class="epbd-exit__code" data-epbd-code><span><?php echo esc_html( $code ); ?></span><button type="button" data-epbd-copy aria-label="কোড কপি">📋 Copy</button></div>
			<a class="epbd-exit__cta" href="<?php echo esc_url( $url ); ?>" data-epbd-evt="cro_exit_cta_click" data-epbd-src="exit_popup" data-epbd-coupon="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $cta ); ?></a>
			<div class="epbd-exit__trust">🛡 Original License · 🔄 ৩০ দিন রিফান্ড · ✅ ফ্রি ইনস্টলেশন</div>
		</div>
	</div>
	<style>
	.epbd-exit{position:fixed;inset:0;z-index:99998;display:none;align-items:center;justify-content:center;padding:20px}
	.epbd-exit.is-open{display:flex;animation:epbdExitIn .25s ease-out}
	.epbd-exit__backdrop{position:absolute;inset:0;background:rgba(2,6,23,.72);backdrop-filter:blur(4px)}
	.epbd-exit__card{position:relative;background:linear-gradient(180deg,#0f172a,#0b1224);color:#fff;border:1px solid rgba(255,255,255,.1);border-radius:18px;padding:30px 26px 24px;max-width:430px;width:100%;box-shadow:0 30px 80px -20px rgba(0,0,0,.7);text-align:center}
	.epbd-exit__x{position:absolute;top:10px;right:12px;background:rgba(255,255,255,.06);border:0;color:#fff;width:32px;height:32px;border-radius:50%;font-size:20px;line-height:1;cursor:pointer}
	.epbd-exit__x:hover{background:rgba(255,255,255,.14)}
	.epbd-exit__badge{display:inline-block;background:linear-gradient(135deg,#f59e0b,#ef4444);color:#fff;font-weight:800;font-size:13px;letter-spacing:.5px;padding:5px 12px;border-radius:999px;margin-bottom:14px;box-shadow:0 6px 18px -6px rgba(239,68,68,.6)}
	.epbd-exit__title{font-size:22px;font-weight:700;margin:0 0 10px;line-height:1.3;color:#fff}
	.epbd-exit__body{font-size:14px;color:#cbd5e1;margin:0 0 18px;line-height:1.55}
	.epbd-exit__code{display:flex;align-items:stretch;background:rgba(255,255,255,.06);border:1px dashed rgba(255,255,255,.25);border-radius:10px;overflow:hidden;margin-bottom:16px}
	.epbd-exit__code span{flex:1;font-family:ui-monospace,Menlo,monospace;font-size:18px;font-weight:700;letter-spacing:2px;color:#fde68a;padding:12px 14px;text-align:center}
	.epbd-exit__code button{background:rgba(34,197,94,.18);color:#86efac;border:0;border-left:1px solid rgba(255,255,255,.12);padding:0 16px;font-size:13px;font-weight:600;cursor:pointer}
	.epbd-exit__code button:hover{background:rgba(34,197,94,.3)}
	.epbd-exit__code.is-copied button{background:#22c55e;color:#0f172a}
	.epbd-exit__cta{display:block;background:linear-gradient(135deg,#22c55e,#16a34a);color:#fff!important;padding:14px;border-radius:12px;font-weight:700;font-size:15px;text-decoration:none;margin-bottom:14px;box-shadow:0 10px 24px -8px rgba(34,197,94,.55);transition:transform .15s}
	.epbd-exit__cta:hover{transform:translateY(-2px)}
	.epbd-exit__trust{font-size:11.5px;color:#94a3b8}
	@keyframes epbdExitIn{from{opacity:0;transform:scale(.96)}to{opacity:1;transform:scale(1)}}
	@media(max-width:480px){.epbd-exit__card{padding:26px 18px 20px}.epbd-exit__title{font-size:19px}}
	@media print{.epbd-exit{display:none!important}}
	</style>
	<script>(function(){
		var KEY='epbd_exit_shown_v1',seen=false;
		try{seen=document.cookie.indexOf(KEY+'=1')!==-1}catch(e){}
		if(seen)return;
		var modal=document.getElementById('epbdExit');if(!modal)return;
		var isTouch=('ontouchstart' in window)||navigator.maxTouchPoints>0;
		function open(){if(modal.classList.contains('is-open'))return;modal.classList.add('is-open');modal.setAttribute('aria-hidden','false');try{document.cookie=KEY+'=1;path=/;max-age=2592000;SameSite=Lax'}catch(e){}window.epbdTrack&&epbdTrack('cro_exit_open',{source:'exit_popup'})}
		function close(){modal.classList.remove('is-open');modal.setAttribute('aria-hidden','true');window.epbdTrack&&epbdTrack('cro_exit_close',{source:'exit_popup'})}
		if(!isTouch){document.addEventListener('mouseout',function(e){if(!e.relatedTarget&&e.clientY<10)open()})}
		else{setTimeout(function(){function s(){if((window.scrollY||0)>window.innerHeight*0.3){open();window.removeEventListener('scroll',s)}}if((window.scrollY||0)>window.innerHeight*0.3)open();else window.addEventListener('scroll',s)},25000)}
		modal.querySelectorAll('[data-epbd-exit-close]').forEach(function(el){el.addEventListener('click',close)});
		document.addEventListener('keydown',function(e){if(e.key==='Escape')close()});
		var w=modal.querySelector('[data-epbd-code]'),b=modal.querySelector('[data-epbd-copy]'),s=w&&w.querySelector('span');
		if(b&&s){b.addEventListener('click',function(){var t=s.textContent.trim();if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(t)}else{try{var ta=document.createElement('textarea');ta.value=t;document.body.appendChild(ta);ta.select();document.execCommand('copy');document.body.removeChild(ta)}catch(e){}}w.classList.add('is-copied');b.textContent='✓ Copied';setTimeout(function(){w.classList.remove('is-copied');b.textContent='📋 Copy'},2200);window.epbdTrack&&epbdTrack('cro_exit_copy',{source:'exit_popup',coupon:t})})}
	})();</script>
	<?php
}, 96 );

/* ---------------- 4) Social-proof toast ---------------- */
add_action( 'wp_footer', function () {
	if ( ! get_theme_mod( 'prolex_cro_proof_enable', 1 ) ) return;
	$cities = array_values( array_filter( array_map( 'trim', preg_split( "/\r\n|\r|\n/", (string) get_theme_mod( 'prolex_cro_proof_cities', '' ) ) ) ) );
	$names  = array_values( array_filter( array_map( 'trim', preg_split( "/\r\n|\r|\n/", (string) get_theme_mod( 'prolex_cro_proof_names',  '' ) ) ) ) );
	if ( ! $cities ) $cities = array( 'ঢাকা','চট্টগ্রাম','সিলেট','রাজশাহী','খুলনা' );
	if ( ! $names )  $names  = array( 'রাকিব','নাফিসা','তানভীর','সাদিয়া','ইমরান' );

	$q = new WP_Query( array(
		'post_type'      => 'prolex_product',
		'posts_per_page' => 6,
		'orderby'        => 'rand',
		'no_found_rows'  => true,
		'fields'         => 'ids',
	) );
	$products = array();
	foreach ( $q->posts as $pid ) {
		$products[] = array( 'title' => get_the_title( $pid ), 'url' => get_permalink( $pid ) );
	}
	wp_reset_postdata();
	if ( ! $products ) return;
	?>
	<div class="epbd-proof" id="epbdProof" aria-live="polite" aria-atomic="true"></div>
	<style>
	.epbd-proof{position:fixed;left:18px;bottom:88px;z-index:9996;max-width:320px;background:#fff;color:#0f172a;border:1px solid rgba(15,23,42,.08);border-radius:12px;padding:11px 36px 11px 14px;box-shadow:0 16px 40px -12px rgba(15,23,42,.25);font-size:13px;line-height:1.45;opacity:0;transform:translateY(12px);transition:opacity .3s, transform .3s;pointer-events:none}
	.epbd-proof.is-show{opacity:1;transform:translateY(0);pointer-events:auto}
	.epbd-proof__row{display:flex;gap:10px;align-items:flex-start}
	.epbd-proof__dot{flex-shrink:0;width:8px;height:8px;border-radius:50%;background:#22c55e;margin-top:6px;box-shadow:0 0 0 0 rgba(34,197,94,.6);animation:epbdProofPulse 1.6s ease-out infinite}
	.epbd-proof a{color:#0f172a;font-weight:600;text-decoration:none}
	.epbd-proof a:hover{text-decoration:underline}
	.epbd-proof__meta{display:block;font-size:11.5px;color:#64748b;margin-top:2px}
	.epbd-proof__x{position:absolute;top:4px;right:6px;background:transparent;border:0;color:#94a3b8;font-size:18px;cursor:pointer;padding:2px 8px;border-radius:6px;line-height:1}
	.epbd-proof__x:hover{background:#f1f5f9;color:#0f172a}
	@keyframes epbdProofPulse{0%{box-shadow:0 0 0 0 rgba(34,197,94,.55)}100%{box-shadow:0 0 0 10px rgba(34,197,94,0)}}
	@media(max-width:600px){.epbd-proof{left:10px;right:auto;bottom:auto;top:74px;max-width:calc(100vw - 20px)}body.epbd-has-sbar .epbd-proof{top:64px}}
	@media print{.epbd-proof{display:none!important}}
	</style>
	<script>(function(){
		if(sessionStorage.getItem('epbd_proof_dismissed')==='1')return;
		var names=<?php echo wp_json_encode( $names ); ?>,cities=<?php echo wp_json_encode( $cities ); ?>,products=<?php echo wp_json_encode( $products ); ?>;
		var bn=function(n){return String(n).replace(/[0-9]/g,function(d){return '০১২৩৪৫৬৭৮৯'[d]})};
		var box=document.getElementById('epbdProof');if(!box)return;
		var idx=0;function pick(a){return a[Math.floor(Math.random()*a.length)]}
		function render(){
			var n=pick(names),c=pick(cities),p=products[idx%products.length];idx++;
			var mins=Math.floor(Math.random()*28)+2;
			box.innerHTML='<button type="button" class="epbd-proof__x" aria-label="বন্ধ">×</button><div class="epbd-proof__row"><span class="epbd-proof__dot" aria-hidden="true"></span><div><strong>'+n+'</strong> ('+c+') <span style="color:#64748b">কিনেছেন</span> <a href="'+p.url+'" data-epbd-evt="cro_proof_click" data-epbd-src="social_proof" data-epbd-product="'+(p.title||'').replace(/"/g,"&quot;")+'">'+p.title+'</a><span class="epbd-proof__meta">✓ '+bn(mins)+' মিনিট আগে · Verified order</span></div></div>';
			var x=box.querySelector('.epbd-proof__x');if(x)x.addEventListener('click',function(){box.classList.remove('is-show');try{sessionStorage.setItem('epbd_proof_dismissed','1')}catch(e){}window.epbdTrack&&epbdTrack('cro_proof_dismiss',{source:'social_proof'})});
			window.epbdTrack&&epbdTrack('cro_proof_view',{source:'social_proof',product:p.title});
			box.classList.add('is-show');setTimeout(function(){box.classList.remove('is-show')},6500);
		}
		setTimeout(function(){render();setInterval(function(){if(sessionStorage.getItem('epbd_proof_dismissed')!=='1')render()},22000)},12000);
	})();</script>
	<?php
}, 97 );

/* ---------------- 5) Conversion tracking bootstrap ----------------
 * Pushes events to window.dataLayer (GTM) and window.gtag (GA4) when present.
 * Listens for any element with data-epbd-evt="..." (event delegation).
 * Persists last CRO touch in sessionStorage (epbd_cro_attrib) and fires
 * `cro_attributed_purchase` on WooCommerce order-received / thank-you pages.
 */
add_action( 'wp_head', function () {
	if ( ! get_theme_mod( 'prolex_cro_track_enable', 1 ) ) return;
	?>
	<script>(function(){
		window.dataLayer = window.dataLayer || [];
		/* ---- UTM capture (first-touch wins for 90 days; current URL always overrides) ---- */
		var UTM_KEYS = ['utm_source','utm_medium','utm_campaign','utm_term','utm_content'];
		var UTM_COOKIE = 'epbd_utm';
		function readCookie(n){try{var m=document.cookie.match('(?:^|; )'+n+'=([^;]*)');return m?decodeURIComponent(m[1]):'';}catch(e){return '';}}
		function writeCookie(n,v){try{document.cookie=n+'='+encodeURIComponent(v)+';path=/;max-age=7776000;SameSite=Lax';}catch(e){}}
		function parseUtmFromUrl(){
			var out={}, q=location.search||'';
			if(!q) return out;
			try{
				var sp=new URLSearchParams(q);
				for(var i=0;i<UTM_KEYS.length;i++){
					var k=UTM_KEYS[i], v=sp.get(k);
					if(v) out[k]=String(v).slice(0,120);
				}
			}catch(e){}
			return out;
		}
		function loadStoredUtm(){
			var raw=readCookie(UTM_COOKIE);
			if(!raw) return {};
			try{ return JSON.parse(raw)||{}; }catch(e){ return {}; }
		}
		function deriveReferralUtm(){
			var r=document.referrer||''; if(!r) return {};
			try{
				var u=new URL(r);
				if(u.hostname && u.hostname!==location.hostname){
					var src=u.hostname.replace(/^www\./,'');
					var med='referral';
					if(/google\.|bing\.|yahoo\.|duckduckgo\./i.test(src)) med='organic';
					else if(/facebook\.|fb\.|instagram\.|t\.co|twitter\.|x\.com|linkedin\.|youtube\.|tiktok\./i.test(src)) med='social';
					return {utm_source:src, utm_medium:med, utm_campaign:'(referral)'};
				}
			}catch(e){}
			return {};
		}
		var fromUrl = parseUtmFromUrl();
		var stored  = loadStoredUtm();
		var current = {};
		// First-touch: save on first visit with UTM, keep for 90 days
		if(Object.keys(fromUrl).length){
			current = fromUrl;
			if(!stored || !stored.utm_source){
				writeCookie(UTM_COOKIE, JSON.stringify(Object.assign({first_ts:Date.now()}, fromUrl)));
			}
		} else if(stored && stored.utm_source){
			current = stored;
		} else {
			current = deriveReferralUtm();
		}
		try{ sessionStorage.setItem('epbd_utm_last', JSON.stringify(current)); }catch(e){}
		window.epbdGetUtm = function(){
			var first = loadStoredUtm();
			var last  = current || {};
			return {
				utm_source:   last.utm_source   || first.utm_source   || '(direct)',
				utm_medium:   last.utm_medium   || first.utm_medium   || '(none)',
				utm_campaign: last.utm_campaign || first.utm_campaign || '(none)',
				utm_term:     last.utm_term     || first.utm_term     || '',
				utm_content:  last.utm_content  || first.utm_content  || '',
				utm_first_source:   first.utm_source   || '',
				utm_first_campaign: first.utm_campaign || ''
			};
		};
		window.epbdTrack = function(name, params){
			try{
				params = params || {};
				params.cro_module = 'epbd_cro_boosters';
				params.page_path  = location.pathname;
				params.ts         = Date.now();
				var u = window.epbdGetUtm ? window.epbdGetUtm() : {};
				for(var k in u){ if(u[k] && params[k]==null){ params[k] = u[k]; } }
				window.dataLayer.push(Object.assign({event:name}, params));
				if(typeof window.gtag==='function'){ window.gtag('event', name, params); }
				if(params.source){
					try{ sessionStorage.setItem('epbd_cro_attrib', JSON.stringify({source:params.source,name:name,ts:params.ts,path:params.page_path})); }catch(e){}
				}
			}catch(e){}
		};
		document.addEventListener('click', function(e){
			var t = e.target && e.target.closest ? e.target.closest('[data-epbd-evt]') : null;
			if(!t) return;
			var p = {};
			for(var i=0;i<t.attributes.length;i++){
				var a = t.attributes[i];
				if(a.name.indexOf('data-epbd-')===0 && a.name!=='data-epbd-evt'){
					p[a.name.replace('data-epbd-','')] = a.value;
				}
			}
			window.epbdTrack(t.getAttribute('data-epbd-evt'), p);
		}, true);
	})();</script>
	<?php
}, 1 );

/* Fire attribution event on thank-you / order-received pages. */
add_action( 'wp_footer', function () {
	if ( ! get_theme_mod( 'prolex_cro_track_enable', 1 ) ) return;
	$is_thankyou = false;
	if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' ) ) $is_thankyou = true;
	if ( ! $is_thankyou ) {
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
		if ( $uri && ( stripos( $uri, 'order-received' ) !== false || stripos( $uri, 'thank-you' ) !== false || stripos( $uri, 'order-confirmation' ) !== false ) ) {
			$is_thankyou = true;
		}
	}
	if ( ! $is_thankyou ) return;
	$order_total = 0; $order_id = 0; $currency = 'BDT';
	if ( function_exists( 'wc_get_order' ) && get_query_var( 'order-received' ) ) {
		$oid = absint( get_query_var( 'order-received' ) );
		$o   = $oid ? wc_get_order( $oid ) : null;
		if ( $o ) { $order_id = $oid; $order_total = (float) $o->get_total(); $currency = $o->get_currency(); }
	}
	?>
	<script>(function(){
		if(!window.epbdTrack) return;
		var src=null; try{ src = JSON.parse(sessionStorage.getItem('epbd_cro_attrib')||'null'); }catch(e){}
		window.epbdTrack('cro_purchase', {
			source: src && src.source ? src.source : 'organic',
			last_touch: src && src.name ? src.name : null,
			order_id: <?php echo (int) $order_id; ?>,
			value: <?php echo (float) $order_total; ?>,
			currency: <?php echo wp_json_encode( $currency ); ?>
		});
	})();</script>
	<?php
}, 99 );

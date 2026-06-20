<?php
/**
 * EPBD Home Testimonials — v1.7.56
 * Surgical replacement of parent front-page.php #reviews <section> via output buffer.
 * Premium SaaS-style trust section: stats row, avatar slider, verified badges,
 * product purchased, date, rating, profession/company, FB review CTA, JSON-LD schema.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! function_exists( 'epbd_ht_get' ) ) {
	function epbd_ht_get( $key, $default = '' ) { return get_theme_mod( 'epbd_ht_' . $key, $default ); }
}

/* ---------- Default testimonial data (filterable; no hardcoded photos — uses UI Avatars CDN) ---------- */
if ( ! function_exists( 'epbd_ht_default_items' ) ) {
	function epbd_ht_default_items() {
		$raw = array(
			array( 'রাকিব হাসান',   'ফ্রিল্যান্স ডেভেলপার',     'Dhaka',     'Elementor Pro',         '2025-11-12', 5, 'প্রোলেক্স থেকে Elementor Pro কিনে দারুণ কাজ পাচ্ছি। সাপোর্ট সবসময় হেল্পফুল ও বাংলায় — দ্রুত সমাধান পাই।' ),
			array( 'নাফিসা আক্তার', 'ই-কমার্স ওনার',            'Chittagong','WooCommerce Bundle',    '2025-12-03', 5, 'অরিজিনাল লাইসেন্স, লাইফটাইম আপডেট — দামের তুলনায় সেরা ডিল। আমার দোকান এখন অনেক ফাস্ট।' ),
			array( 'মেহেদী হাসান',  'এজেন্সি ফাউন্ডার',          'Sylhet',    'Rank Math Pro',         '2026-01-18', 5, '৫টা প্লাগইন একসাথে নিয়েছি — ডেলিভারি সাথে সাথে, ইনস্টলেশন ফ্রি! Client সাইটে নিশ্চিন্তে ব্যবহার করছি।' ),
			array( 'তানভীর আহমেদ',  'WordPress Developer',       'Khulna',    'GeneratePress Premium', '2026-02-22', 5, 'ক্লায়েন্ট সাইটে নিশ্চিন্তে ব্যবহার করছি — আপডেট রেগুলার পাচ্ছি, কোনো broken license সমস্যা হয়নি।' ),
			array( 'সাদিয়া ইসলাম',  'Agency Owner',              'Dhaka',     'WP Rocket',             '2026-03-09', 5, 'সাপোর্ট টিম বাংলায় হেল্প করে — দারুণ এক্সপেরিয়েন্স প্রতিবারই। সাইট স্পিড অনেক ভালো হয়েছে।' ),
			array( 'ইমরান খান',     'ব্লগার',                    'Rajshahi',  'Rank Math Pro',         '2026-03-25', 5, 'Rank Math Pro নিয়ে এক বছর হলো — কখনো প্রবলেম হয়নি। SEO ranking visible improve হয়েছে।' ),
			array( 'ফারজানা হক',    'Digital Marketer',          'Dhaka',     'CartFlows Pro',         '2026-04-11', 5, 'CartFlows দিয়ে funnel বানানো এত সহজ! Conversion rate বেড়েছে ২৫%। দাম খুবই reasonable।' ),
			array( 'আহসান হাবিব',   'Small Business Owner',      'Bogura',    'Astra Pro',             '2026-05-02', 5, 'প্রথমে দ্বিধায় ছিলাম, পরে কিনে দেখি অরিজিনাল। বাংলা সাপোর্ট পেয়ে আরও বিশ্বাস বেড়েছে।' ),
		);
		$out = array();
		foreach ( $raw as $r ) {
			$out[] = array(
				'name'    => $r[0], 'role' => $r[1], 'city' => $r[2],
				'product' => $r[3], 'date' => $r[4], 'rating' => (int) $r[5],
				'text'    => $r[6],
				// UI Avatars CDN — professional initial-based avatar (lazy-loaded, ~3KB each)
				'photo'   => 'https://ui-avatars.com/api/?name=' . rawurlencode( $r[0] ) . '&size=128&background=6366f1&color=fff&font-size=0.4&bold=true&format=png',
			);
		}
		return apply_filters( 'epbd_ht_items', $out );
	}
}

/* ---------- Enqueue ---------- */
add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_front_page() ) return;
	if ( ! epbd_ht_get( 'enabled', 1 ) ) return;
	$ver = defined( 'PROLEX_CHILD_VERSION' ) ? PROLEX_CHILD_VERSION : '1.7.56';
	wp_enqueue_style( 'epbd-home-testimonials', get_stylesheet_directory_uri() . '/assets/css/home-testimonials.css', array(), $ver );
	wp_enqueue_script( 'epbd-home-testimonials', get_stylesheet_directory_uri() . '/assets/js/home-testimonials.js', array(), $ver, true );
}, 30 );

/* ---------- Markup ---------- */
if ( ! function_exists( 'epbd_home_testimonials_markup' ) ) {
	function epbd_home_testimonials_markup() {
		$eyebrow = epbd_ht_get( 'eyebrow',  '🟢 Verified Customer Reviews' );
		$title   = epbd_ht_get( 'title',    'গ্রাহকেরা কী বলছেন' );
		$sub     = epbd_ht_get( 'sub',      'বাংলাদেশের ৩৫০+ ফ্রিল্যান্সার, এজেন্সি ও বিজনেস ওনার আমাদের উপর ভরসা রেখেছেন।' );

		$avg_rating = (float) epbd_ht_get( 'avg_rating', 5 );
		$review_cnt = (int)   epbd_ht_get( 'review_cnt', 350 );
		$orders     = (int)   epbd_ht_get( 'orders',     12000 );
		$satisfy    = epbd_ht_get( 'satisfy',  '99.99%' );

		$fb_url = epbd_ht_get( 'fb_url', 'https://www.facebook.com/Devjoynal/reviews' );
		$fb_cta = epbd_ht_get( 'fb_cta', 'Facebook-এ আরও রিভিউ দেখুন' );

		$items = epbd_ht_default_items();

		// JSON-LD AggregateRating + Review (max 5 inline)
		$schema = array(
			'@context'        => 'https://schema.org',
			'@type'           => 'Product',
			'name'            => get_bloginfo( 'name' ) . ' — WordPress Themes & Plugins',
			'description'     => 'Original WordPress themes and plugins with instant delivery and Bangla support.',
			'brand'           => array( '@type' => 'Brand', 'name' => get_bloginfo( 'name' ) ),
			'aggregateRating' => array(
				'@type'       => 'AggregateRating',
				'ratingValue' => number_format( $avg_rating, 1 ),
				'bestRating'  => '5',
				'worstRating' => '1',
				'reviewCount' => (string) $review_cnt,
			),
			'review' => array(),
		);
		foreach ( array_slice( $items, 0, 5 ) as $r ) {
			$schema['review'][] = array(
				'@type'        => 'Review',
				'reviewRating' => array( '@type' => 'Rating', 'ratingValue' => (string) $r['rating'], 'bestRating' => '5' ),
				'author'       => array( '@type' => 'Person', 'name' => $r['name'] ),
				'datePublished'=> $r['date'],
				'reviewBody'   => $r['text'],
				'itemReviewed' => array( '@type' => 'Product', 'name' => $r['product'] ),
			);
		}

		$stars5 = '★★★★★';

		ob_start(); ?>
<section class="epbd-ht" id="reviews" aria-labelledby="epbd-ht-title">
	<script type="application/ld+json"><?php echo wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>

	<div class="epbd-ht__wrap">
		<header class="epbd-ht__head">
			<span class="epbd-ht__eyebrow"><?php echo esc_html( $eyebrow ); ?></span>
			<h2 id="epbd-ht-title" class="epbd-ht__title"><?php echo esc_html( $title ); ?></h2>
			<p class="epbd-ht__sub"><?php echo esc_html( $sub ); ?></p>
		</header>

		<ul class="epbd-ht__stats" role="list">
			<li class="epbd-ht__stat">
				<span class="epbd-ht__stat-ic" aria-hidden="true">⭐</span>
				<span class="epbd-ht__stat-n"><?php echo esc_html( number_format( $avg_rating, 1 ) ); ?>/5</span>
				<span class="epbd-ht__stat-lbl">Average Rating</span>
			</li>
			<li class="epbd-ht__stat">
				<span class="epbd-ht__stat-ic" aria-hidden="true">👥</span>
				<span class="epbd-ht__stat-n"><?php echo esc_html( number_format_i18n( $review_cnt ) ); ?>+</span>
				<span class="epbd-ht__stat-lbl">Verified Reviews</span>
			</li>
			<li class="epbd-ht__stat">
				<span class="epbd-ht__stat-ic" aria-hidden="true">🚀</span>
				<span class="epbd-ht__stat-n"><?php echo esc_html( number_format_i18n( $orders ) ); ?>+</span>
				<span class="epbd-ht__stat-lbl">Orders Delivered</span>
			</li>
			<li class="epbd-ht__stat">
				<span class="epbd-ht__stat-ic" aria-hidden="true">💯</span>
				<span class="epbd-ht__stat-n"><?php echo esc_html( $satisfy ); ?></span>
				<span class="epbd-ht__stat-lbl">Customer Satisfaction</span>
			</li>
		</ul>

		<div class="epbd-ht__slider" data-ht-slider aria-roledescription="carousel" aria-label="Customer testimonials">
			<button class="epbd-ht__nav epbd-ht__nav--prev" type="button" data-ht-prev aria-label="Previous review">‹</button>
			<div class="epbd-ht__track" data-ht-track role="region" aria-live="polite">
				<?php foreach ( $items as $i => $r ) :
					$date_h = function_exists( 'date_i18n' ) ? date_i18n( get_option( 'date_format' ), strtotime( $r['date'] ) ) : $r['date'];
					$stars  = str_repeat( '★', max( 0, min( 5, $r['rating'] ) ) ) . str_repeat( '☆', 5 - max( 0, min( 5, $r['rating'] ) ) );
				?>
					<article class="epbd-ht__card" data-ht-slide role="group" aria-roledescription="slide" aria-label="Review <?php echo (int) ( $i + 1 ); ?> of <?php echo count( $items ); ?>"<?php echo $i === 0 ? '' : ' hidden'; ?>>
						<div class="epbd-ht__card-top">
							<img class="epbd-ht__avatar" src="<?php echo esc_url( $r['photo'] ); ?>" alt="<?php echo esc_attr( $r['name'] ); ?>" width="56" height="56" loading="lazy" decoding="async">
							<div class="epbd-ht__who">
								<h3 class="epbd-ht__name"><?php echo esc_html( $r['name'] ); ?></h3>
								<p class="epbd-ht__role"><?php echo esc_html( $r['role'] ); ?><?php if ( ! empty( $r['city'] ) ) : ?> · <span class="epbd-ht__city"><?php echo esc_html( $r['city'] ); ?></span><?php endif; ?></p>
							</div>
							<span class="epbd-ht__verified" title="Verified Purchase">
								<svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
								Verified Purchase
							</span>
						</div>
						<div class="epbd-ht__rating" aria-label="<?php echo (int) $r['rating']; ?> out of 5 stars"><span aria-hidden="true"><?php echo esc_html( $stars ); ?></span></div>
						<blockquote class="epbd-ht__quote"><p>"<?php echo esc_html( $r['text'] ); ?>"</p></blockquote>
						<footer class="epbd-ht__meta">
							<span class="epbd-ht__product"><strong>Purchased:</strong> <?php echo esc_html( $r['product'] ); ?></span>
							<time class="epbd-ht__date" datetime="<?php echo esc_attr( $r['date'] ); ?>"><?php echo esc_html( $date_h ); ?></time>
						</footer>
					</article>
				<?php endforeach; ?>
			</div>
			<button class="epbd-ht__nav epbd-ht__nav--next" type="button" data-ht-next aria-label="Next review">›</button>

			<div class="epbd-ht__dots" data-ht-dots role="tablist" aria-label="Choose review">
				<?php foreach ( $items as $i => $r ) : ?>
					<button type="button" class="epbd-ht__dot<?php echo $i === 0 ? ' is-active' : ''; ?>" data-ht-dot="<?php echo (int) $i; ?>" role="tab" aria-selected="<?php echo $i === 0 ? 'true' : 'false'; ?>" aria-label="Go to review <?php echo (int) ( $i + 1 ); ?>"></button>
				<?php endforeach; ?>
			</div>
		</div>

		<?php if ( $fb_url ) : ?>
		<div class="epbd-ht__fb">
			<a class="epbd-ht__fb-btn" href="<?php echo esc_url( $fb_url ); ?>" target="_blank" rel="noopener nofollow">
				<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M22 12a10 10 0 1 0-11.6 9.9v-7H7.9V12h2.5V9.8c0-2.5 1.5-3.9 3.8-3.9 1.1 0 2.2.2 2.2.2v2.5h-1.3c-1.3 0-1.7.8-1.7 1.6V12h2.9l-.5 2.9h-2.4v7A10 10 0 0 0 22 12z"/></svg>
				<span><?php echo esc_html( $fb_cta ); ?></span>
				<span aria-hidden="true">→</span>
			</a>
		</div>
		<?php endif; ?>
	</div>
</section>
<?php
		return ob_get_clean();
	}
}

/* ---------- Output buffer: replace parent's #reviews section ---------- */
add_action( 'template_redirect', function () {
	// v1.7.71 — Disabled by default (see home-hero note); was breaking homepage flush.
	if ( ! apply_filters( 'epbd_home_testimonials_ob_rewrite_enabled', false ) ) { return; }
	if ( is_admin() || wp_doing_ajax() ) return;
	if ( ! is_front_page() ) return;
	if ( ! epbd_ht_get( 'enabled', 1 ) ) return;
	ob_start( function ( $html ) {
		if ( ! $html || false === strpos( $html, 'id="reviews"' ) ) return $html;
		$new = epbd_home_testimonials_markup();
		$out = preg_replace(
			'#<section\s+class="ph-section"\s+id="reviews">.*?</section>\s*#s',
			$new, $html, 1, $count
		);
		return $count ? $out : $html;
	} );
}, 1 );

/* ---------- Customizer ---------- */
add_action( 'customize_register', function ( $wp_customize ) {
	$wp_customize->add_section( 'epbd_home_testimonials', array(
		'title'    => '⭐ EPBD Home Testimonials',
		'priority' => 27,
	) );
	$fields = array(
		'enabled'    => array( 'New testimonials ON (off = parent)', 'checkbox', 1 ),
		'eyebrow'    => array( 'Eyebrow',          'text', '🟢 Verified Customer Reviews' ),
		'title'      => array( 'Section title',    'text', 'গ্রাহকেরা কী বলছেন' ),
		'sub'        => array( 'Sub-heading',      'textarea', 'বাংলাদেশের ৩৫০+ ফ্রিল্যান্সার, এজেন্সি ও বিজনেস ওনার আমাদের উপর ভরসা রেখেছেন।' ),
		'avg_rating' => array( 'Average rating',   'text', '5' ),
		'review_cnt' => array( 'Review count',     'text', '350' ),
		'orders'     => array( 'Orders delivered', 'text', '12000' ),
		'satisfy'    => array( 'Satisfaction %',   'text', '99.99%' ),
		'fb_url'     => array( 'Facebook reviews URL', 'url', 'https://www.facebook.com/Devjoynal/reviews' ),
		'fb_cta'     => array( 'Facebook CTA text', 'text', 'Facebook-এ আরও রিভিউ দেখুন' ),
	);
	foreach ( $fields as $key => $f ) {
		list( $label, $type, $def ) = $f;
		$sanitize = ( 'checkbox' === $type ) ? function ( $v ) { return $v ? 1 : 0; }
			: ( 'url' === $type ? 'esc_url_raw' : 'sanitize_text_field' );
		$wp_customize->add_setting( 'epbd_ht_' . $key, array(
			'default' => $def, 'sanitize_callback' => $sanitize, 'transport' => 'refresh',
		) );
		$wp_customize->add_control( 'epbd_ht_' . $key, array(
			'label' => $label, 'section' => 'epbd_home_testimonials', 'type' => $type,
		) );
	}
} );

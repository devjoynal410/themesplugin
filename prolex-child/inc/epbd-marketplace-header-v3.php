<?php
/**
 * EPBD Marketplace Header v3
 * --------------------------------------------------------------
 * 3-row marketplace-style header (promo strip + dark navy nav +
 * category strip with overlay search) inspired by reference
 * plugintheme.net design.
 *
 * 100% dynamic — every label, URL, color, category list, coupon,
 * countdown and CTA is editable from Customizer → "Marketplace
 * Header v3" panel. No hardcoded business content.
 *
 * Enable: Appearance → Customize → Marketplace Header v3 →
 *         "Use Marketplace Header v3" toggle ON.
 *
 * @package prolex-child
 * @since   1.7.75
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Quick helper. */
function epbd_mh3_mod( $key, $default = '' ) {
	return get_theme_mod( 'epbd_mh3_' . $key, $default );
}

/** Is the new header enabled? */
function epbd_mh3_enabled() {
	$d = epbd_mh3_defaults();
	return (int) epbd_mh3_mod( 'enable', $d['enable'] ) === 1;
}

/** Defaults for every editable string. */
function epbd_mh3_defaults() {
	return array(
		'enable'             => 1,
		// Promo strip
		'promo_enable'       => 1,
		'promo_badge'        => 'সীমিত অফার',
		'promo_text'         => '🎁 প্রথম অর্ডারে ৫% ছাড় — কোড: WELCOME5',
		'promo_refund'       => '৩০ দিন প্রি-অ্যাক্টিভেশন রিফান্ড',
		'promo_end'          => '', // ISO datetime e.g. 2026-12-31T23:59:59 — empty hides countdown
		'promo_cta_label'    => 'এখনই কিনুন',
		'promo_cta_url'      => home_url( '/shop/' ),
		'promo_grad_from'    => '#009473',
		'promo_grad_to'      => '#005a46',
		// Brand / row 2
		'main_bg'            => '#0b1120',
		'accent'             => '#00a884',
		'accent2'            => '#ff8a00',
		'brand_tagline'      => 'Digital Marketplace',
		'premium_label'      => 'প্রিমিয়াম কিনুন',
		'premium_url'        => home_url( '/shop/' ),
		// Categories / row 3
		'cat_bg'             => '#0f172a',
		'categories'         => "ওয়ার্ডপ্রেস প্লাগইন|/plugins/\nওয়ার্ডপ্রেস থিম|/themes/\nউ-কমার্স প্লাগইন|/product-category/woocommerce/\nএলিমেন্টর কিট|/product-category/elementor-kit/\nলাইসেন্স|/licenses/\nবান্ডেল অফার|/bundles/",
		'search_placeholder' => 'প্লাগইন বা থিম খুঁজুন...',
		'show_language'      => 0,
	);
}

/** Parse "Label|URL" lines. */
function epbd_mh3_parse_pairs( $raw ) {
	$out = array();
	foreach ( preg_split( "/\r?\n/", (string) $raw ) as $line ) {
		$line = trim( $line );
		if ( $line === '' ) { continue; }
		$p = array_map( 'trim', explode( '|', $line, 2 ) );
		if ( count( $p ) === 2 && $p[0] !== '' && $p[1] !== '' ) {
			$url = ( strpos( $p[1], 'http' ) === 0 ) ? $p[1] : home_url( $p[1] );
			$out[] = array( 'label' => $p[0], 'url' => esc_url( $url ) );
		}
	}
	return $out;
}

/* ────────────────────── Customizer Panel ────────────────────── */
add_action( 'customize_register', function ( $wp_customize ) {
	$d = epbd_mh3_defaults();

	$wp_customize->add_panel( 'epbd_mh3_panel', array(
		'title'    => __( '🛍️ Marketplace Header v3', 'prolex-child' ),
		'priority' => 28,
	) );

	$sections = array(
		'toggle'   => __( '১. Enable / Disable', 'prolex-child' ),
		'promo'    => __( '২. Promo Strip (top bar)', 'prolex-child' ),
		'brand'    => __( '৩. Brand & Main Row', 'prolex-child' ),
		'cats'     => __( '৪. Categories & Search', 'prolex-child' ),
		'colors'   => __( '৫. Colors', 'prolex-child' ),
	);
	foreach ( $sections as $slug => $title ) {
		$wp_customize->add_section( 'epbd_mh3_sec_' . $slug, array(
			'title' => $title,
			'panel' => 'epbd_mh3_panel',
		) );
	}

	$add = function ( $key, $section, $label, $type = 'text' ) use ( $wp_customize, $d ) {
		$wp_customize->add_setting( 'epbd_mh3_' . $key, array(
			'default'           => isset( $d[ $key ] ) ? $d[ $key ] : '',
			'sanitize_callback' => $type === 'url'      ? 'esc_url_raw'
				: ( $type === 'checkbox' ? 'absint'
				: ( $type === 'textarea' ? 'sanitize_textarea_field'
				: 'sanitize_text_field' ) ),
		) );
		if ( $type === 'color' ) {
			$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'epbd_mh3_' . $key, array(
				'label' => $label, 'section' => 'epbd_mh3_sec_' . $section,
			) ) );
		} else {
			$wp_customize->add_control( 'epbd_mh3_' . $key, array(
				'label'   => $label,
				'section' => 'epbd_mh3_sec_' . $section,
				'type'    => $type === 'checkbox' ? 'checkbox' : ( $type === 'textarea' ? 'textarea' : 'text' ),
			) );
		}
	};

	$add( 'enable',             'toggle', __( 'Use Marketplace Header v3 (overrides default header)', 'prolex-child' ), 'checkbox' );

	$add( 'promo_enable',       'promo',  __( 'Show promo strip', 'prolex-child' ), 'checkbox' );
	$add( 'promo_badge',        'promo',  __( 'Badge text', 'prolex-child' ) );
	$add( 'promo_text',         'promo',  __( 'Promo text (HTML allowed for <b>, emoji)', 'prolex-child' ) );
	$add( 'promo_refund',       'promo',  __( 'Right-side trust line (e.g. refund)', 'prolex-child' ) );
	$add( 'promo_end',          'promo',  __( 'Countdown end (ISO: 2026-12-31T23:59:59 — empty hides)', 'prolex-child' ) );
	$add( 'promo_cta_label',    'promo',  __( 'CTA button label', 'prolex-child' ) );
	$add( 'promo_cta_url',      'promo',  __( 'CTA URL', 'prolex-child' ), 'url' );

	$add( 'brand_tagline',      'brand',  __( 'Brand tagline (under logo)', 'prolex-child' ) );
	$add( 'premium_label',      'brand',  __( 'Premium CTA label', 'prolex-child' ) );
	$add( 'premium_url',        'brand',  __( 'Premium CTA URL', 'prolex-child' ), 'url' );
	$add( 'show_language',      'brand',  __( 'Show language pill (WPML/Polylang only)', 'prolex-child' ), 'checkbox' );

	$add( 'categories',         'cats',   __( 'Category links — one per line, "Label|URL or /path/"', 'prolex-child' ), 'textarea' );
	$add( 'search_placeholder', 'cats',   __( 'Search placeholder', 'prolex-child' ) );

	$add( 'promo_grad_from',    'colors', __( 'Promo gradient — from', 'prolex-child' ), 'color' );
	$add( 'promo_grad_to',      'colors', __( 'Promo gradient — to',   'prolex-child' ), 'color' );
	$add( 'main_bg',            'colors', __( 'Main navy background',  'prolex-child' ), 'color' );
	$add( 'cat_bg',             'colors', __( 'Category row background','prolex-child' ), 'color' );
	$add( 'accent',             'colors', __( 'Accent (teal)',         'prolex-child' ), 'color' );
	$add( 'accent2',            'colors', __( 'Accent 2 (orange)',     'prolex-child' ), 'color' );
} );

/* ────────────────────── Assets ────────────────────── */
add_action( 'wp_enqueue_scripts', function () {
	if ( ! epbd_mh3_enabled() ) { return; }
	wp_enqueue_style(
		'epbd-mh3',
		get_stylesheet_directory_uri() . '/assets/marketplace-header-v3.css',
		array(),
		PROLEX_CHILD_VERSION
	);
	wp_enqueue_script(
		'epbd-mh3',
		get_stylesheet_directory_uri() . '/assets/marketplace-header-v3.js',
		array(),
		PROLEX_CHILD_VERSION,
		true
	);

	// Inject CSS variables from theme_mods.
	$d = epbd_mh3_defaults();
	$css = sprintf(
		':root{--mh3-grad-from:%s;--mh3-grad-to:%s;--mh3-main:%s;--mh3-cat:%s;--mh3-accent:%s;--mh3-accent2:%s;}',
		esc_attr( epbd_mh3_mod( 'promo_grad_from', $d['promo_grad_from'] ) ),
		esc_attr( epbd_mh3_mod( 'promo_grad_to',   $d['promo_grad_to']   ) ),
		esc_attr( epbd_mh3_mod( 'main_bg',         $d['main_bg']         ) ),
		esc_attr( epbd_mh3_mod( 'cat_bg',          $d['cat_bg']          ) ),
		esc_attr( epbd_mh3_mod( 'accent',          $d['accent']          ) ),
		esc_attr( epbd_mh3_mod( 'accent2',         $d['accent2']         ) )
	);
	wp_add_inline_style( 'epbd-mh3', $css );
}, 20 );

/* ────────────────────── Render ────────────────────── */
function epbd_mh3_render() {
	$d = epbd_mh3_defaults();
	$brand_n = function_exists( 'prolex_brand_name' ) ? prolex_brand_name() : get_bloginfo( 'name' );
	$brand_l = function_exists( 'prolex_brand_logo' ) ? prolex_brand_logo() : '';
	$login_url = is_user_logged_in()
		? ( function_exists( 'prolex_account_url' ) ? prolex_account_url() : home_url( '/my-account/' ) )
		: wp_login_url( home_url( '/' ) );
	$login_label = is_user_logged_in()
		? get_theme_mod( 'prolex_header_account_label', __( 'অ্যাকাউন্ট', 'prolex-child' ) )
		: get_theme_mod( 'prolex_header_login_label', __( 'লগইন', 'prolex-child' ) );
	$cart_url  = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );
	$cart_html = function_exists( 'epbd_ph_cart_count_html' ) ? epbd_ph_cart_count_html() : '';
	$nav       = function_exists( 'epbd_ph_nav_items' ) ? epbd_ph_nav_items() : array();
	$cats      = epbd_mh3_parse_pairs( epbd_mh3_mod( 'categories', $d['categories'] ) );

	$promo_on  = (int) epbd_mh3_mod( 'promo_enable', 1 ) === 1;
	$promo_end = trim( (string) epbd_mh3_mod( 'promo_end', '' ) );
	?>
	<div class="mh3" data-mh3>
		<?php if ( $promo_on ) : ?>
		<div class="mh3-promo">
			<div class="mh3-promo__inner">
				<div class="mh3-promo__left">
					<?php $b = epbd_mh3_mod( 'promo_badge', $d['promo_badge'] ); if ( $b ) : ?>
						<span class="mh3-promo__badge"><?php echo esc_html( $b ); ?></span>
					<?php endif; ?>
					<p class="mh3-promo__text"><?php echo wp_kses_post( epbd_mh3_mod( 'promo_text', $d['promo_text'] ) ); ?></p>
				</div>
				<div class="mh3-promo__right">
					<?php $r = epbd_mh3_mod( 'promo_refund', $d['promo_refund'] ); if ( $r ) : ?>
						<span class="mh3-promo__refund">
							<svg width="14" height="14" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 2a8 8 0 100 16 8 8 0 000-16zm0 14a6 6 0 110-12 6 6 0 010 12zm-.75-9.25h1.5v5.5h-1.5v-5.5z"/></svg>
							<?php echo esc_html( $r ); ?>
						</span>
					<?php endif; ?>
					<?php if ( $promo_end !== '' ) : ?>
						<div class="mh3-promo__cd" data-mh3-cd data-end="<?php echo esc_attr( $promo_end ); ?>" aria-live="polite">
							<span class="mh3-promo__cd-label">শেষ হবে:</span>
							<span class="mh3-promo__cd-cell" data-h>০০</span>
							<span class="mh3-promo__cd-sep">:</span>
							<span class="mh3-promo__cd-cell" data-m>০০</span>
							<span class="mh3-promo__cd-sep">:</span>
							<span class="mh3-promo__cd-cell" data-s>০০</span>
						</div>
					<?php endif; ?>
					<a class="mh3-promo__cta" href="<?php echo esc_url( epbd_mh3_mod( 'promo_cta_url', $d['promo_cta_url'] ) ); ?>">
						<?php echo esc_html( epbd_mh3_mod( 'promo_cta_label', $d['promo_cta_label'] ) ); ?>
						<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg>
					</a>
				</div>
			</div>
		</div>
		<?php endif; ?>

		<div class="mh3-main">
			<div class="mh3-main__inner">
				<div class="mh3-main__left">
					<a class="mh3-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home" aria-label="<?php echo esc_attr( $brand_n ); ?>">
						<?php if ( $brand_l ) : ?>
							<img class="mh3-brand__logo" src="<?php echo esc_url( $brand_l ); ?>" alt="<?php echo esc_attr( $brand_n ); ?>" width="40" height="40" decoding="async" fetchpriority="high">
						<?php else : ?>
							<span class="mh3-brand__mark" aria-hidden="true"><?php echo esc_html( mb_substr( $brand_n, 0, 2 ) ); ?></span>
						<?php endif; ?>
						<span class="mh3-brand__txt">
							<span class="mh3-brand__name"><?php echo esc_html( $brand_n ); ?></span>
							<?php $tg = epbd_mh3_mod( 'brand_tagline', $d['brand_tagline'] ); if ( $tg ) : ?>
								<span class="mh3-brand__tagline"><?php echo esc_html( $tg ); ?></span>
							<?php endif; ?>
						</span>
					</a>

					<?php if ( ! empty( $nav ) ) : ?>
					<nav class="mh3-nav" aria-label="<?php esc_attr_e( 'প্রধান মেনু', 'prolex-child' ); ?>">
						<?php foreach ( $nav as $i => $it ) : $cur = ( $i === 0 ) ? ' mh3-nav__a--cur' : ''; ?>
							<a class="mh3-nav__a<?php echo esc_attr( $cur ); ?>" href="<?php echo esc_url( $it['url'] ); ?>"><?php echo esc_html( $it['label'] ); ?></a>
						<?php endforeach; ?>
					</nav>
					<?php endif; ?>
				</div>

				<div class="mh3-main__right">
					<a class="mh3-premium" href="<?php echo esc_url( epbd_mh3_mod( 'premium_url', $d['premium_url'] ) ); ?>">
						<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
						<?php echo esc_html( epbd_mh3_mod( 'premium_label', $d['premium_label'] ) ); ?>
					</a>

					<span class="mh3-sep" aria-hidden="true"></span>

					<a class="mh3-icon mh3-icon--login" href="<?php echo esc_url( $login_url ); ?>">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>
						<span><?php echo esc_html( $login_label ); ?></span>
					</a>

					<a class="mh3-icon mh3-icon--cart" href="<?php echo esc_url( $cart_url ); ?>" aria-label="<?php esc_attr_e( 'কার্ট', 'prolex-child' ); ?>">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
						<?php echo $cart_html; // already escaped by helper ?>
					</a>

					<button type="button" class="mh3-icon mh3-icon--search" data-mh3-search-open aria-label="<?php esc_attr_e( 'অনুসন্ধান', 'prolex-child' ); ?>">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
					</button>

					<?php if ( (int) epbd_mh3_mod( 'show_language', 0 ) && ( defined( 'ICL_LANGUAGE_CODE' ) || function_exists( 'pll_the_languages' ) ) ) : ?>
					<div class="mh3-lang">
						<?php if ( function_exists( 'pll_the_languages' ) ) { pll_the_languages( array( 'dropdown' => 1 ) ); } else { do_action( 'wpml_add_language_selector' ); } ?>
					</div>
					<?php endif; ?>
				</div>
			</div>
		</div>

		<?php if ( ! empty( $cats ) ) : ?>
		<div class="mh3-cats">
			<div class="mh3-cats__inner">
				<div class="mh3-cats__list">
					<?php foreach ( $cats as $c ) : ?>
						<a class="mh3-cats__a" href="<?php echo esc_url( $c['url'] ); ?>"><?php echo esc_html( $c['label'] ); ?></a>
					<?php endforeach; ?>
				</div>
				<button type="button" class="mh3-cats__searchbtn" data-mh3-search-open>
					<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
					<span><?php echo esc_html( epbd_mh3_mod( 'search_placeholder', $d['search_placeholder'] ) ); ?></span>
				</button>
			</div>
		</div>
		<?php endif; ?>

		<!-- Overlay search -->
		<div class="mh3-overlay" data-mh3-search hidden>
			<button type="button" class="mh3-overlay__close" data-mh3-search-close aria-label="<?php esc_attr_e( 'বন্ধ করুন', 'prolex-child' ); ?>">×</button>
			<form class="mh3-overlay__form" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<svg class="mh3-overlay__icon" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
				<input type="search" name="s" placeholder="<?php echo esc_attr( epbd_mh3_mod( 'search_placeholder', $d['search_placeholder'] ) ); ?>" autocomplete="off" data-mh3-search-input>
				<?php if ( class_exists( 'WooCommerce' ) ) : ?>
					<input type="hidden" name="post_type" value="product">
				<?php endif; ?>
				<button type="submit" class="mh3-overlay__submit"><?php esc_html_e( 'খুঁজুন', 'prolex-child' ); ?></button>
			</form>
			<p class="mh3-overlay__hint"><?php esc_html_e( 'Esc চাপুন বন্ধ করতে', 'prolex-child' ); ?></p>
		</div>
	</div>
	<?php
}

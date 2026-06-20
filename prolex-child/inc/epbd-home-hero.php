<?php
/**
 * EPBD Home Hero — v1.7.55
 * Surgical replacement of parent front-page.php hero block via output buffer.
 * Original .ph-hero <section> block stays in parent; child swaps it at render time.
 * All copy/colors/links Customizer-driven; toggle to disable falls back to parent.
 *
 * Action: epbd_home_hero_render() — re-usable shortcode-style emitter.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! function_exists( 'epbd_hh_get' ) ) {
	function epbd_hh_get( $key, $default = '' ) {
		return get_theme_mod( 'epbd_hh_' . $key, $default );
	}
}

/* ---------- Enqueue ---------- */
add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_front_page() ) return;
	if ( ! epbd_hh_get( 'enabled', 1 ) ) return;
	$ver = defined( 'PROLEX_CHILD_VERSION' ) ? PROLEX_CHILD_VERSION : '1.7.55';
	wp_enqueue_style( 'epbd-home-hero', get_stylesheet_directory_uri() . '/assets/css/home-hero.css', array(), $ver );
	wp_enqueue_script( 'epbd-home-hero', get_stylesheet_directory_uri() . '/assets/js/home-hero.js', array(), $ver, true );
	wp_localize_script( 'epbd-home-hero', 'EPBD_HH', array(
		'ajax'   => admin_url( 'admin-ajax.php' ),
		'nonce'  => wp_create_nonce( 'epbd_ph_search' ),
		'action' => 'epbd_ph_search',
	) );
}, 30 );

/* ---------- Hero markup ---------- */
if ( ! function_exists( 'epbd_home_hero_markup' ) ) {
	function epbd_home_hero_markup() {
		$badge   = epbd_hh_get( 'badge',    '🟢 Trusted by Bangladeshi WordPress Users' );
		$title   = epbd_hh_get( 'title',    'Premium WordPress Themes & Plugins in Bangladesh' );
		$sub     = epbd_hh_get( 'subtitle', 'Buy Original WordPress Themes, Plugins and Tools with Instant Delivery, Verified License and বাংলা Support.' );

		$stats = array(
			array( '🧩', '25+ Premium Products' ),
			array( '⚡', 'Instant Delivery'      ),
			array( '🛡️', 'Verified License'      ),
			array( '💬', 'বাংলা Support'         ),
		);

		$cta1_t  = epbd_hh_get( 'cta1_text', '🛒 Browse Products' );
		$cta1_u  = epbd_hh_get( 'cta1_url',  function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/') );
		$cta2_t  = epbd_hh_get( 'cta2_text', '💬 WhatsApp Support' );
		$wa_num  = get_theme_mod( 'prolex_whatsapp_number', '8801919052411' );
		$cta2_u  = epbd_hh_get( 'cta2_url',  'https://wa.me/' . preg_replace( '/\D+/', '', $wa_num ) );

		$trust_line = epbd_hh_get( 'trust_line', 'Trusted by Freelancers, Agencies & Business Owners in Bangladesh' );

		$popular = array_filter( array_map( 'trim', explode( '|',
			epbd_hh_get( 'popular', 'Elementor Pro|Rank Math Pro|GeneratePress Premium|WP Rocket|CartFlows Pro' )
		) ) );

		$glass = array(
			array( '🟢', 'Original Products' ),
			array( '⚡', 'Instant Access'    ),
			array( '💬', 'বাংলা Support'     ),
			array( '🛡️', 'Verified License'  ),
		);

		ob_start(); ?>
<section class="epbd-hh" id="epbd-home-hero" aria-labelledby="epbd-hh-title">
	<div class="epbd-hh__bg" aria-hidden="true">
		<span class="epbd-hh__orb epbd-hh__orb--a"></span>
		<span class="epbd-hh__orb epbd-hh__orb--b"></span>
		<span class="epbd-hh__grid"></span>
	</div>
	<div class="epbd-hh__wrap">
		<div class="epbd-hh__content">
			<span class="epbd-hh__badge"><?php echo esc_html( $badge ); ?></span>
			<h1 id="epbd-hh-title" class="epbd-hh__title"><?php echo esc_html( $title ); ?></h1>
			<p class="epbd-hh__sub"><?php echo esc_html( $sub ); ?></p>

			<ul class="epbd-hh__stats" role="list">
				<?php foreach ( $stats as $s ) : ?>
					<li class="epbd-hh__stat">
						<span class="epbd-hh__stat-ic" aria-hidden="true"><?php echo esc_html( $s[0] ); ?></span>
						<span class="epbd-hh__stat-tx"><?php echo esc_html( $s[1] ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>

			<div class="epbd-hh__cta">
				<a class="epbd-hh__btn epbd-hh__btn--primary" href="<?php echo esc_url( $cta1_u ); ?>"><?php echo esc_html( $cta1_t ); ?></a>
				<a class="epbd-hh__btn epbd-hh__btn--secondary" href="<?php echo esc_url( $cta2_u ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $cta2_t ); ?></a>
			</div>

			<div class="epbd-hh__trust" aria-label="Customer rating">
				<span class="epbd-hh__stars" aria-hidden="true">★★★★★</span>
				<span class="epbd-hh__trust-tx"><?php echo esc_html( $trust_line ); ?></span>
			</div>
		</div>

		<div class="epbd-hh__visual" aria-hidden="true">
			<div class="epbd-hh__panel">
				<div class="epbd-hh__panel-bar">
					<span></span><span></span><span></span>
					<span class="epbd-hh__panel-lbl">WordPress · Admin</span>
				</div>
				<div class="epbd-hh__panel-body">
					<div class="epbd-hh__chips">
						<span class="epbd-hh__chip">WooCommerce</span>
						<span class="epbd-hh__chip">Elementor</span>
						<span class="epbd-hh__chip">Rank Math</span>
						<span class="epbd-hh__chip">GeneratePress</span>
					</div>
					<div class="epbd-hh__meter">
						<div class="epbd-hh__meter-row"><span>Speed</span><i style="width:96%"></i><b>96</b></div>
						<div class="epbd-hh__meter-row"><span>SEO</span><i style="width:100%"></i><b>100</b></div>
						<div class="epbd-hh__meter-row"><span>Security</span><i style="width:98%"></i><b>A+</b></div>
					</div>
				</div>
			</div>
			<?php foreach ( $glass as $i => $g ) : ?>
				<div class="epbd-hh__glass epbd-hh__glass--<?php echo (int) $i; ?>">
					<span class="epbd-hh__glass-ic"><?php echo esc_html( $g[0] ); ?></span>
					<span class="epbd-hh__glass-tx"><?php echo esc_html( $g[1] ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="epbd-hh__search-wrap">
			<form class="epbd-hh__search" role="search" autocomplete="off" data-hh-search>
				<label for="epbd-hh-q" class="screen-reader-text">Search products</label>
				<svg class="epbd-hh__search-ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2"/><path d="m20 20-3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
				<input type="search" id="epbd-hh-q" placeholder="🔍 Search Plugins, Themes, Tools..." aria-label="Search Plugins, Themes, Tools" data-hh-q>
				<button type="submit" class="epbd-hh__search-btn">Search</button>
				<div class="epbd-hh__suggest" data-hh-suggest role="listbox" hidden></div>
			</form>
			<?php if ( $popular ) : ?>
				<div class="epbd-hh__pop" aria-label="Popular searches">
					<span class="epbd-hh__pop-lbl">Popular:</span>
					<?php foreach ( $popular as $p ) : ?>
						<a class="epbd-hh__pop-tag" href="<?php echo esc_url( add_query_arg( 's', urlencode( $p ), home_url( '/shop/' ) ) ); ?>" data-hh-pop="<?php echo esc_attr( $p ); ?>"><?php echo esc_html( $p ); ?></a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>
</section>
<?php
		return ob_get_clean();
	}
}

/* ---------- Output buffer: replace parent's .ph-hero block ---------- */
add_action( 'template_redirect', function () {
	// v1.7.71 — Disabled: huge ob_start over full HTML body could fail PCRE on
	// the homepage and silently zero the buffer at flush. Re-enabled via filter.
	if ( ! apply_filters( 'epbd_home_hero_ob_rewrite_enabled', false ) ) { return; }
	if ( is_admin() || wp_doing_ajax() ) return;
	if ( ! is_front_page() ) return;
	if ( ! epbd_hh_get( 'enabled', 1 ) ) return;
	ob_start( function ( $html ) {
		if ( ! $html || false === strpos( $html, 'ph-hero' ) ) return $html;
		$new = epbd_home_hero_markup();
		// Match the outermost <section class="ph-hero"> ... </section> (single occurrence)
		$out = preg_replace(
			'#<section\s+class="ph-hero">.*?</section>\s*#s',
			$new,
			$html,
			1,
			$count
		);
		return $count ? $out : $html;
	} );
}, 0 );

/* ---------- Customizer ---------- */
add_action( 'customize_register', function ( $wp_customize ) {
	$wp_customize->add_section( 'epbd_home_hero', array(
		'title'    => '🚀 EPBD Home Hero',
		'priority' => 26,
	) );
	$fields = array(
		'enabled'    => array( 'New hero ON (off = parent hero)', 'checkbox', 1 ),
		'badge'      => array( 'Top badge',           'text', '🟢 Trusted by Bangladeshi WordPress Users' ),
		'title'      => array( 'H1 title',            'text', 'Premium WordPress Themes & Plugins in Bangladesh' ),
		'subtitle'   => array( 'Sub heading',         'textarea', 'Buy Original WordPress Themes, Plugins and Tools with Instant Delivery, Verified License and বাংলা Support.' ),
		'cta1_text'  => array( 'Primary CTA text',    'text', '🛒 Browse Products' ),
		'cta1_url'   => array( 'Primary CTA URL',     'url',  home_url( '/shop/' ) ),
		'cta2_text'  => array( 'Secondary CTA text',  'text', '💬 WhatsApp Support' ),
		'cta2_url'   => array( 'Secondary CTA URL',   'url',  'https://wa.me/8801919052411' ),
		'trust_line' => array( 'Trust line',          'text', 'Trusted by Freelancers, Agencies & Business Owners in Bangladesh' ),
		'popular'    => array( 'Popular searches ( | separated )', 'text', 'Elementor Pro|Rank Math Pro|GeneratePress Premium|WP Rocket|CartFlows Pro' ),
	);
	foreach ( $fields as $key => $f ) {
		list( $label, $type, $def ) = $f;
		$sanitize = ( 'checkbox' === $type )
			? function ( $v ) { return $v ? 1 : 0; }
			: ( 'url' === $type ? 'esc_url_raw' : 'sanitize_text_field' );
		$wp_customize->add_setting( 'epbd_hh_' . $key, array(
			'default'           => $def,
			'sanitize_callback' => $sanitize,
			'transport'         => 'refresh',
		) );
		$wp_customize->add_control( 'epbd_hh_' . $key, array(
			'label'   => $label,
			'section' => 'epbd_home_hero',
			'type'    => $type,
		) );
	}
} );

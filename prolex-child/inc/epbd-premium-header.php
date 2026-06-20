<?php
/**
 * EPBD Premium Marketplace Header (v1.7.54)
 * ─────────────────────────────────────────────────────────────────────
 * Owns the new Header rebuild: Customizer settings, AJAX product
 * search endpoint, WooCommerce cart-fragment integration and the
 * frontend asset enqueue. The actual markup lives in header.php.
 *
 * Hard rules (per project memory):
 *   • Nothing hardcoded — every label, color, URL is theme_mod with a
 *     sane default so the site owner can edit from Appearance →
 *     Customize without touching code.
 *   • Existing data, WooCommerce orders, customers, products, SEO and
 *     URLs untouched. This file only adds presentation + AJAX search.
 *
 * @package prolex-child
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ──────────────────────────── Helpers ─────────────────────────────── */

if ( ! function_exists( 'epbd_ph_get' ) ) {
	function epbd_ph_get( $key, $default = '' ) { return get_theme_mod( 'epbd_ph_' . $key, $default ); }
}

if ( ! function_exists( 'epbd_ph_settings' ) ) {
	function epbd_ph_settings() {
		return array(
			/* trust bar */
			'trust_enable'    => (int) epbd_ph_get( 'trust_enable', 1 ),
			'trust_desktop'   => (string) epbd_ph_get( 'trust_desktop', '⭐ Verified License | ⚡ Instant Delivery | 💬 বাংলা Support | 🛡 Secure Checkout' ),
			'trust_mobile'    => (string) epbd_ph_get( 'trust_mobile', '⭐ Verified License | 💬 বাংলা Support' ),
			'trust_bg'        => (string) epbd_ph_get( 'trust_bg', '#0b1220' ),
			'trust_fg'        => (string) epbd_ph_get( 'trust_fg', '#e2e8f0' ),

			/* brand */
			'tagline'         => (string) epbd_ph_get( 'tagline', 'Premium WordPress Themes & Plugins Marketplace' ),

			/* search */
			'search_enable'   => (int) epbd_ph_get( 'search_enable', 1 ),
			'search_ph'       => (string) epbd_ph_get( 'search_ph', 'প্লাগইন, থিম বা প্রোডাক্ট খুঁজুন…' ),

			/* nav (used only if no `primary` menu is assigned) */
			'nav_fallback'    => (string) epbd_ph_get( 'nav_fallback',
				"Home|/\nPlugins|/plugins/\nThemes|/themes/\nShop|/shop/\nBlog|/blog/\nContact|/contact/" ),

			/* trust badges inside header */
			'badges'          => (string) epbd_ph_get( 'badges',
				"✅ Original Products\n✅ Verified License\n✅ বাংলা Support\n✅ Instant Delivery" ),
			'badges_enable'   => (int) epbd_ph_get( 'badges_enable', 1 ),

			/* colors */
			'primary'         => (string) epbd_ph_get( 'primary', '#6366f1' ),
			'primary_glow'    => (string) epbd_ph_get( 'primary_glow', '#8b5cf6' ),
			'surface'         => (string) epbd_ph_get( 'surface', '#0f172a' ),
			'surface_2'       => (string) epbd_ph_get( 'surface_2', '#1e293b' ),
			'text'            => (string) epbd_ph_get( 'text', '#f8fafc' ),
			'muted'           => (string) epbd_ph_get( 'muted', '#94a3b8' ),

			/* shrink behaviour */
			'sticky_shrink'   => (int) epbd_ph_get( 'sticky_shrink', 1 ),
		);
	}
}

if ( ! function_exists( 'epbd_ph_nav_items' ) ) {
	function epbd_ph_nav_items() {
		$s = epbd_ph_settings();
		$out = array();
		foreach ( preg_split( "/\r?\n/", $s['nav_fallback'] ) as $line ) {
			$line = trim( $line );
			if ( $line === '' ) { continue; }
			$p = array_map( 'trim', explode( '|', $line, 2 ) );
			if ( count( $p ) === 2 && $p[0] !== '' && $p[1] !== '' ) {
				$out[] = array( 'label' => $p[0], 'url' => esc_url( home_url( $p[1] ) ) );
			}
		}
		return $out;
	}
}

if ( ! function_exists( 'epbd_ph_lines' ) ) {
	function epbd_ph_lines( $s ) {
		$out = array();
		foreach ( preg_split( "/\r?\n/", (string) $s ) as $l ) {
			$l = trim( $l );
			if ( $l !== '' ) { $out[] = $l; }
		}
		return $out;
	}
}

/* ───────────────────── WC mini-cart fragments ─────────────────────── */

if ( ! function_exists( 'epbd_ph_cart_count_html' ) ) {
	function epbd_ph_cart_count_html() {
		$n = ( function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
		$attr = $n > 0 ? '' : 'hidden';
		return '<span class="epbd-ph-cart__count" data-cart-count ' . $attr . '>' . esc_html( (string) $n ) . '</span>';
	}
}

if ( ! function_exists( 'epbd_ph_mini_cart_html' ) ) {
	function epbd_ph_mini_cart_html() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) { return '<div class="epbd-ph-mc__empty">Cart unavailable</div>'; }
		ob_start();
		echo '<div class="epbd-ph-mc__inner" data-mini-cart-inner>';
		woocommerce_mini_cart();
		echo '</div>';
		return ob_get_clean();
	}
}

add_filter( 'woocommerce_add_to_cart_fragments', function ( $f ) {
	$f['[data-cart-count]']      = epbd_ph_cart_count_html();
	$f['[data-mini-cart-inner]'] = epbd_ph_mini_cart_html();
	return $f;
}, 99 );

/* ───────────────────────── AJAX product search ────────────────────── */

add_action( 'wp_ajax_epbd_ph_search',        'epbd_ph_search_callback' );
add_action( 'wp_ajax_nopriv_epbd_ph_search', 'epbd_ph_search_callback' );

if ( ! function_exists( 'epbd_ph_search_callback' ) ) {
	function epbd_ph_search_callback() {
		$q = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
		if ( mb_strlen( $q ) < 2 ) { wp_send_json( array( 'items' => array(), 'q' => $q ) ); }

		$post_types = post_type_exists( 'product' ) ? array( 'product', 'post', 'page' ) : array( 'post', 'page' );
		$args = array(
			'post_type'      => $post_types,
			'post_status'    => 'publish',
			'posts_per_page' => 8,
			's'              => $q,
			'no_found_rows'  => true,
			'orderby'        => 'relevance',
		);
		$items = array();

		$wp_q = new WP_Query( $args );
		while ( $wp_q->have_posts() ) {
			$wp_q->the_post();
			$id  = get_the_ID();
			$img = get_the_post_thumbnail_url( $id, 'thumbnail' );
			$row = array(
				'id'    => $id,
				'title' => wp_strip_all_tags( get_the_title() ),
				'url'   => get_permalink( $id ),
				'type'  => get_post_type( $id ),
				'img'   => $img ? esc_url_raw( $img ) : '',
			);
			if ( $row['type'] === 'product' && function_exists( 'wc_get_product' ) ) {
				$p = wc_get_product( $id );
				if ( $p ) {
					$row['price'] = wp_strip_all_tags( $p->get_price_html() );
					$row['sku']   = $p->get_sku();
				}
			}
			$items[] = $row;
		}
		wp_reset_postdata();

		// SKU exact-match boost (products only)
		if ( post_type_exists( 'product' ) ) {
			$sku_q = new WP_Query( array(
				'post_type'      => 'product',
				'posts_per_page' => 3,
				'meta_query'     => array( array( 'key' => '_sku', 'value' => $q, 'compare' => 'LIKE' ) ),
				'no_found_rows'  => true,
			) );
			while ( $sku_q->have_posts() ) {
				$sku_q->the_post();
				$id  = get_the_ID();
				$dup = false;
				foreach ( $items as $it ) { if ( $it['id'] === $id ) { $dup = true; break; } }
				if ( $dup ) { continue; }
				$items[] = array(
					'id'    => $id,
					'title' => wp_strip_all_tags( get_the_title() ),
					'url'   => get_permalink( $id ),
					'type'  => 'product',
					'img'   => esc_url_raw( (string) get_the_post_thumbnail_url( $id, 'thumbnail' ) ),
					'sku'   => $q,
				);
			}
			wp_reset_postdata();
		}
		wp_send_json( array( 'items' => array_slice( $items, 0, 10 ), 'q' => $q ) );
	}
}

/* ───────────────────────── Asset enqueue ──────────────────────────── */

add_action( 'wp_enqueue_scripts', function () {
	if ( is_admin() ) { return; }
	$ver = defined( 'PROLEX_CHILD_VERSION' ) ? PROLEX_CHILD_VERSION : '1.7.54';
	wp_enqueue_style(
		'epbd-premium-header',
		get_stylesheet_directory_uri() . '/assets/css/premium-header.css',
		array(), $ver
	);

	// Inject CSS variables from Customizer.
	$s   = epbd_ph_settings();
	$css = ':root{'
		. '--epbd-ph-primary:' . esc_attr( $s['primary'] ) . ';'
		. '--epbd-ph-primary-glow:' . esc_attr( $s['primary_glow'] ) . ';'
		. '--epbd-ph-surface:' . esc_attr( $s['surface'] ) . ';'
		. '--epbd-ph-surface-2:' . esc_attr( $s['surface_2'] ) . ';'
		. '--epbd-ph-text:' . esc_attr( $s['text'] ) . ';'
		. '--epbd-ph-muted:' . esc_attr( $s['muted'] ) . ';'
		. '--epbd-ph-trust-bg:' . esc_attr( $s['trust_bg'] ) . ';'
		. '--epbd-ph-trust-fg:' . esc_attr( $s['trust_fg'] ) . ';'
		. '}';
	wp_add_inline_style( 'epbd-premium-header', $css );

	wp_enqueue_script(
		'epbd-premium-header',
		get_stylesheet_directory_uri() . '/assets/js/premium-header.js',
		array(), $ver, true
	);
	wp_localize_script( 'epbd-premium-header', 'EPBD_PH', array(
		'ajax_url'      => admin_url( 'admin-ajax.php' ),
		'search_action' => 'epbd_ph_search',
		'shop_url'      => esc_url_raw( home_url( '/shop/' ) ),
		'cart_url'      => esc_url_raw( wc_get_cart_url() ?: home_url( '/cart/' ) ),
		'sticky_shrink' => (int) $s['sticky_shrink'],
		'rest_presence' => esc_url_raw( rest_url( 'epbd/v1/presence' ) ),
		'i18n'          => array(
			'recent'      => __( 'সাম্প্রতিক অনুসন্ধান', 'prolex-child' ),
			'no_results'  => __( 'কোনো ফলাফল পাওয়া যায়নি', 'prolex-child' ),
			'view_all'    => __( 'সব ফলাফল দেখুন →', 'prolex-child' ),
			'searching'   => __( 'খুঁজছি…', 'prolex-child' ),
			'menu'        => __( 'মেনু', 'prolex-child' ),
			'close'       => __( 'বন্ধ করুন', 'prolex-child' ),
			'cart'        => __( 'কার্ট', 'prolex-child' ),
			'mini_cart'   => __( 'আপনার কার্ট', 'prolex-child' ),
		),
	) );
}, 11 );

/* ───────────────────────── Customizer ─────────────────────────────── */

add_action( 'customize_register', function ( $wp_customize ) {
	$wp_customize->add_section( 'epbd_premium_header', array(
		'title'    => __( '🚀 Premium Header (v1.7.54)', 'prolex-child' ),
		'priority' => 24,
	) );

	$add = function ( $id, $label, $type = 'text', $default = '', $desc = '' ) use ( $wp_customize ) {
		$wp_customize->add_setting( 'epbd_ph_' . $id, array(
			'default'           => $default,
			'sanitize_callback' => $type === 'color' ? 'sanitize_hex_color' : ( $type === 'checkbox' ? function ( $v ) { return $v ? 1 : 0; } : ( $type === 'textarea' ? 'sanitize_textarea_field' : 'sanitize_text_field' ) ),
			'transport'         => 'refresh',
		) );
		if ( $type === 'color' ) {
			$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'epbd_ph_' . $id, array(
				'label' => $label, 'section' => 'epbd_premium_header', 'description' => $desc,
			) ) );
		} else {
			$wp_customize->add_control( 'epbd_ph_' . $id, array(
				'label' => $label, 'section' => 'epbd_premium_header', 'type' => $type, 'description' => $desc,
			) );
		}
	};

	$add( 'trust_enable', __( 'Top Trust Bar দেখান', 'prolex-child' ), 'checkbox', 1 );
	$add( 'trust_desktop', __( 'Trust Bar — Desktop (| দিয়ে আলাদা)', 'prolex-child' ), 'text', '⭐ Verified License | ⚡ Instant Delivery | 💬 বাংলা Support | 🛡 Secure Checkout' );
	$add( 'trust_mobile',  __( 'Trust Bar — Mobile', 'prolex-child' ), 'text', '⭐ Verified License | 💬 বাংলা Support' );
	$add( 'trust_bg', __( 'Trust Bar background', 'prolex-child' ), 'color', '#0b1220' );
	$add( 'trust_fg', __( 'Trust Bar text', 'prolex-child' ), 'color', '#e2e8f0' );
	$add( 'tagline', __( 'Brand tagline', 'prolex-child' ), 'text', 'Premium WordPress Themes & Plugins Marketplace' );
	$add( 'search_enable', __( 'Search bar দেখান', 'prolex-child' ), 'checkbox', 1 );
	$add( 'search_ph', __( 'Search placeholder', 'prolex-child' ), 'text', 'প্লাগইন, থিম বা প্রোডাক্ট খুঁজুন…' );
	$add( 'nav_fallback', __( 'Nav menu fallback (Label|URL প্রতি লাইনে)', 'prolex-child' ), 'textarea', "Home|/\nPlugins|/plugins/\nThemes|/themes/\nShop|/shop/\nBlog|/blog/\nContact|/contact/", __( '`primary` nav menu assigned না থাকলে এই fallback ব্যবহার হবে।', 'prolex-child' ) );
	$add( 'badges_enable', __( 'Header trust badges দেখান', 'prolex-child' ), 'checkbox', 1 );
	$add( 'badges', __( 'Trust badges (প্রতি লাইনে একটি)', 'prolex-child' ), 'textarea', "✅ Original Products\n✅ Verified License\n✅ বাংলা Support\n✅ Instant Delivery" );
	$add( 'sticky_shrink', __( 'Scroll-এ sticky shrink', 'prolex-child' ), 'checkbox', 1 );
	$add( 'primary', __( 'Primary color', 'prolex-child' ), 'color', '#6366f1' );
	$add( 'primary_glow', __( 'Primary glow', 'prolex-child' ), 'color', '#8b5cf6' );
	$add( 'surface', __( 'Surface (header bg)', 'prolex-child' ), 'color', '#0f172a' );
	$add( 'surface_2', __( 'Surface 2 (drawer bg)', 'prolex-child' ), 'color', '#1e293b' );
	$add( 'text', __( 'Header text color', 'prolex-child' ), 'color', '#f8fafc' );
	$add( 'muted', __( 'Muted text color', 'prolex-child' ), 'color', '#94a3b8' );
} );

/* ──────────────── Suppress legacy header CSS leak ─────────────────── */

/**
 * The retired floating-glass + masthead theme used to inject ~300 lines of
 * .epbdg__* and .epbd-mast__* CSS via inline <style> blocks inside header.php.
 * With v1.7.54 the markup is gone, but stray rules from other modules
 * (e.g. theme-settings.php) that target #tp-aibot-panel relative to the old
 * header height still need a reset. Keep the body class hook for backward
 * compatibility with rules elsewhere in the project.
 */
add_filter( 'body_class', function ( $c ) {
	$c[] = 'epbd-ph-shell';   // new
	$c[] = 'epbd-glass-shell'; // legacy hook so unrelated CSS keeps working
	return array_values( array_unique( $c ) );
}, 5 );

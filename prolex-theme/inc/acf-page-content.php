<?php
/**
 * Themes Plugin Page Content — per-page ACF text/CTA overrides.
 *
 * Goal: site owner can edit every visible heading, sub-heading, CTA label,
 * info-box text from each page's own Edit screen, without touching code.
 *
 * Design:
 *  - prolex_field($key, $default, $pid=null) — returns get_field() if set,
 *    else $default. Works whether ACF is installed or not (zero-regression).
 *  - Registers 5 ACF field groups via acf_add_local_field_group() — ACF Free
 *    is sufficient; only flat text/textarea/wysiwyg fields, no repeaters.
 *  - Field groups attach by page slug / post_type so each page Edit screen
 *    shows only its own overrides.
 *
 * Templates wrap user-facing strings with:
 *     <?php echo esc_html( prolex_field( 'hero_title', 'Default text' ) ); ?>
 * If owner leaves the field empty, default is used — never blank output.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* ------------------------------------------------------------------
 * Helper: prolex_field
 * ------------------------------------------------------------------ */
if ( ! function_exists( 'prolex_field' ) ) {
	function prolex_field( $key, $default = '', $pid = null ) {
		if ( ! function_exists( 'get_field' ) ) return $default;
		if ( $pid === null ) {
			$pid = function_exists( 'get_queried_object_id' ) ? get_queried_object_id() : 0;
			if ( ! $pid && in_the_loop() ) $pid = get_the_ID();
		}
		if ( ! $pid ) return $default;
		$v = get_field( $key, $pid );
		if ( $v === null || $v === false || $v === '' ) return $default;
		return $v;
	}
	function prolex_field_html( $key, $default = '', $pid = null ) {
		$v = prolex_field( $key, $default, $pid );
		return is_string( $v ) ? $v : $default;
	}
}

/* ------------------------------------------------------------------
 * Register ACF field groups (only when ACF is active)
 * ------------------------------------------------------------------ */
add_action( 'acf/init', 'prolex_register_page_content_groups' );

/* ------------------------------------------------------------------
 * Server-side hard limits (defence-in-depth)
 * ACF's `maxlength` is enforced by the admin JS; a determined editor
 * (or REST/Quick-Edit) could bypass it. acf/update_value clamps the
 * stored value to the same limit before it lands in postmeta.
 * ------------------------------------------------------------------ */
if ( ! function_exists( 'prolex_acf_clamp_value' ) ) {
	function prolex_acf_clamp_value( $value, $post_id, $field ) {
		if ( ! is_string( $value ) ) return $value;
		$max = isset( $field['maxlength'] ) ? (int) $field['maxlength'] : 0;
		$type = isset( $field['type'] ) ? $field['type'] : '';
		$key  = isset( $field['key'] )  ? (string) $field['key'] : '';
		// Only clamp fields we registered (key prefix `field_prolex_`).
		if ( strpos( $key, 'field_prolex_' ) !== 0 ) return $value;
		// Strip control chars (except tab/newline) that can break layouts.
		$value = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value );
		// For single-line text, collapse newlines to spaces.
		if ( $type === 'text' ) {
			$value = preg_replace( '/\s*[\r\n]+\s*/u', ' ', $value );
			$value = trim( $value );
		}
		// URL field: must be a valid http(s) URL or empty.
		if ( $key === 'field_prolex_pg_cta_url' && $value !== '' ) {
			$value = esc_url_raw( $value );
			if ( ! preg_match( '#^https?://#i', $value ) ) $value = '';
		}
		// Clamp by character count (multibyte-safe).
		if ( $max > 0 && function_exists( 'mb_strlen' ) && mb_strlen( $value, 'UTF-8' ) > $max ) {
			$value = mb_substr( $value, 0, $max, 'UTF-8' );
		}
		return $value;
	}
	add_filter( 'acf/update_value/type=text',     'prolex_acf_clamp_value', 10, 3 );
	add_filter( 'acf/update_value/type=textarea', 'prolex_acf_clamp_value', 10, 3 );
}

function prolex_register_page_content_groups() {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) return;

	// Sensible character limits per field type to prevent broken headings / overflow.
	// Heading ~80, subheading/CTA-desc ~200, info-box ~500, eyebrow/label ~40, URL ~300.
	$text = function( $name, $label, $instructions = '', $maxlength = 120 ) {
		return array(
			'key' => 'field_prolex_' . $name,
			'label' => $label,
			'name' => $name,
			'type' => 'text',
			'instructions' => $instructions,
			'maxlength' => (int) $maxlength,
		);
	};
	$ta = function( $name, $label, $rows = 3, $maxlength = 300 ) {
		return array(
			'key' => 'field_prolex_' . $name,
			'label' => $label,
			'name' => $name,
			'type' => 'textarea',
			'rows' => $rows,
			'maxlength' => (int) $maxlength,
			'new_lines' => 'br',
		);
	};
	$wysiwyg = function( $name, $label ) {
		return array(
			'key' => 'field_prolex_' . $name,
			'label' => $label,
			'name' => $name,
			'type' => 'wysiwyg',
			'tabs' => 'all',
			'toolbar' => 'full',
			'media_upload' => 1,
		);
	};

	/* ---------- Product page ---------- */
	acf_add_local_field_group( array(
		'key' => 'group_prolex_product_text',
		'title' => '🛒 Product Page — টেক্সট/CTA Overrides',
		'fields' => array(
			$text( 'pp_hero_eyebrow',   'Hero eyebrow badge',        'সর্বোচ্চ ৪০ অক্ষর — যেমন: 🔥 বেস্টসেলার', 40 ),
			$text( 'pp_hero_subtitle',  'Hero sub-headline',         'সর্বোচ্চ ১৫০ অক্ষর', 150 ),
			$text( 'pp_cta_buy_label',  'কেনার বাটন লেবেল',           'সর্বোচ্চ ৩০ অক্ষর — ডিফল্ট: এখনই কিনুন', 30 ),
			$text( 'pp_cta_whatsapp',   'WhatsApp বাটন লেবেল',         'সর্বোচ্চ ৩০ অক্ষর', 30 ),
			$text( 'pp_steps_heading',  'Steps section heading',     'সর্বোচ্চ ৮০ অক্ষর', 80 ),
			$text( 'pp_faq_heading',    'FAQ section heading',       'সর্বোচ্চ ৮০ অক্ষর', 80 ),
			$text( 'pp_reviews_heading','Reviews section heading',   'সর্বোচ্চ ৮০ অক্ষর', 80 ),
			$text( 'pp_problems_heading','Problems section heading', 'সর্বোচ্চ ৮০ অক্ষর', 80 ),
			$ta(   'pp_activation_box', 'Activation info-box টেক্সট', 4, 500 ),
			$text( 'pp_bottom_cta_title',  'Bottom CTA টাইটেল',      'সর্বোচ্চ ৮০ অক্ষর', 80 ),
			$ta(   'pp_bottom_cta_desc',   'Bottom CTA বর্ণনা', 2, 200 ),
		),
		'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'prolex_product' ) ) ),
		'position' => 'normal',
		'menu_order' => 5,
		'label_placement' => 'top',
	) );

	/* ---------- Homepage ---------- */
	acf_add_local_field_group( array(
		'key' => 'group_prolex_home_text',
		'title' => '🏠 Homepage — টেক্সট/CTA Overrides',
		'fields' => array(
			$text( 'hp_notice_bar',     'Top notice bar টেক্সট',     'সর্বোচ্চ ১২০ অক্ষর', 120 ),
			$text( 'hp_hero_eyebrow',   'Hero eyebrow',              'সর্বোচ্চ ৬০ অক্ষর', 60 ),
			$text( 'hp_hero_title',     'Hero টাইটেল',                'সর্বোচ্চ ৮০ অক্ষর', 80 ),
			$ta(   'hp_hero_subtitle',  'Hero সাব-টাইটেল', 2, 220 ),
			$text( 'hp_hero_cta_primary',   'Primary CTA লেবেল',     'সর্বোচ্চ ৩০ অক্ষর', 30 ),
			$text( 'hp_hero_cta_secondary', 'Secondary CTA লেবেল',   'সর্বোচ্চ ৩০ অক্ষর', 30 ),
			$text( 'hp_features_heading',   'Features section heading',   'সর্বোচ্চ ৮০ অক্ষর', 80 ),
			$text( 'hp_categories_heading', 'Categories section heading', 'সর্বোচ্চ ৮০ অক্ষর', 80 ),
			$text( 'hp_reviews_heading',    'Reviews section heading',    'সর্বোচ্চ ৮০ অক্ষর', 80 ),
			$text( 'hp_bottom_cta_title',   'Bottom CTA টাইটেল',          'সর্বোচ্চ ৮০ অক্ষর', 80 ),
			$ta(   'hp_bottom_cta_desc',    'Bottom CTA বর্ণনা', 2, 220 ),
		),
		'location' => array(
			array( array( 'param' => 'page_type', 'operator' => '==', 'value' => 'front_page' ) ),
			array( array( 'param' => 'page',      'operator' => '==', 'value' => get_option( 'page_on_front' ) ) ),
		),
		'position' => 'normal',
		'menu_order' => 5,
	) );

	/* ---------- About / Contact / Policy generic Page Content overrides ---------- */
	acf_add_local_field_group( array(
		'key' => 'group_prolex_page_text',
		'title' => '📄 Page — টেক্সট/CTA Overrides',
		'fields' => array(
			$text(    'pg_hero_eyebrow',  'Hero eyebrow',                                       'সর্বোচ্চ ৪০ অক্ষর', 40 ),
			$text(    'pg_hero_title',    'Hero টাইটেল (খালি = ডিফল্ট পেইজ টাইটেল)',           'সর্বোচ্চ ৮০ অক্ষর', 80 ),
			$ta(      'pg_hero_subtitle', 'Hero সাব-টাইটেল', 2, 220 ),
			$wysiwyg( 'pg_body_override', 'Body কন্টেন্ট override (খালি = থিম ডিফল্ট)' ),
			$text(    'pg_cta_label',     'CTA বাটন লেবেল',                                     'সর্বোচ্চ ৩০ অক্ষর', 30 ),
			$text(    'pg_cta_url',       'CTA বাটন URL',                                       'সম্পূর্ণ https://… URL', 300 ),
		),
		'location' => array(
			array( array( 'param' => 'page_template', 'operator' => '==', 'value' => 'page-about.php' ) ),
			array( array( 'param' => 'page_template', 'operator' => '==', 'value' => 'page-contact.php' ) ),
			array( array( 'param' => 'page_template', 'operator' => '==', 'value' => 'page-privacy-policy.php' ) ),
			array( array( 'param' => 'page_template', 'operator' => '==', 'value' => 'page-refund-policy.php' ) ),
			array( array( 'param' => 'page_template', 'operator' => '==', 'value' => 'page-terms-conditions.php' ) ),
			array( array( 'param' => 'post_type',     'operator' => '==', 'value' => 'page' ) ),
		),
		'position' => 'normal',
		'menu_order' => 5,
	) );
}

/* ------------------------------------------------------------------
 * Admin notice on dashboard if ACF is not active.
 * ------------------------------------------------------------------ */
add_action( 'admin_notices', function () {
	if ( function_exists( 'get_field' ) ) return;
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || $screen->base !== 'dashboard' ) return;
	echo '<div class="notice notice-info"><p><strong>Themes Plugin Page Content:</strong> ACF (Advanced Custom Fields) প্লাগইন install + activate করুন — তাহলে প্রতিটি পেইজের Edit screen থেকে heading, subtitle, CTA, info-box ইত্যাদি সব টেক্সট সরাসরি এডিট করতে পারবেন। ACF ছাড়া সাইট আগের মতোই default টেক্সট দেখাবে।</p></div>';
} );
